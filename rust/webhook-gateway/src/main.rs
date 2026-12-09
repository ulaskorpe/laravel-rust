use std::sync::Arc;

use axum::{
    body::Bytes,
    extract::State,
    http::{HeaderMap, StatusCode},
    response::IntoResponse,
    routing::{get, post},
    Json, Router,
};
use chrono::Utc;
use hmac::{Hmac, Mac};
use serde::{Deserialize, Serialize};
use serde_json::json;
use sha2::Sha256;
use tracing::{error, info, warn};

type HmacSha256 = Hmac<Sha256>;

#[derive(Clone)]
struct AppState {
    redis: redis::aio::MultiplexedConnection,
    queue: String,
    secret: String,
}

#[tokio::main]
async fn main() -> Result<(), Box<dyn std::error::Error>> {
    tracing_subscriber::fmt()
        .with_env_filter(
            tracing_subscriber::EnvFilter::try_from_default_env()
                .unwrap_or_else(|_| "info".into()),
        )
        .init();

    let port: u16 = std::env::var("GATEWAY_PORT")
        .ok()
        .and_then(|value| value.parse().ok())
        .unwrap_or(8090);
    let redis_url =
        std::env::var("REDIS_URL").unwrap_or_else(|_| "redis://laravel-rust-redis:6379".into());
    let queue = std::env::var("WEBHOOK_QUEUE").unwrap_or_else(|_| "webhook:inbound".into());
    let secret = std::env::var("ZERNIO_WEBHOOK_SECRET").unwrap_or_else(|_| "dev-secret".into());

    let client = redis::Client::open(redis_url)?;
    let redis = client.get_multiplexed_async_connection().await?;

    let state = Arc::new(AppState {
        redis,
        queue,
        secret,
    });

    let app = Router::new()
        .route("/", get(index))
        .route("/health", get(health))
        .route("/webhooks/zernio", post(zernio_webhook).get(zernio_webhook_info))
        .with_state(state);

    let addr = std::net::SocketAddr::from(([0, 0, 0, 0], port));
    let listener = tokio::net::TcpListener::bind(addr).await?;
    info!("webhook gateway listening on {addr}");
    axum::serve(listener, app).await?;

    Ok(())
}

async fn index(State(state): State<Arc<AppState>>) -> impl IntoResponse {
    (
        StatusCode::OK,
        Json(json!({
            "service": "webhook-gateway",
            "queue": state.queue,
            "endpoints": {
                "GET /health": "Redis baglantisini raporlar",
                "POST /webhooks/zernio": "Zernio webhook alir; X-Zernio-Signature (HMAC-SHA256) zorunlu",
                "GET /webhooks/zernio": "Bu aciklama"
            },
            "note": "Bu adres yalnizca Docker aginda cozulur. Host/tarayici icin http://localhost:8090 kullanin.",
            "simulate": "docker compose exec -u dev app php artisan webhooks:simulate --channel=whatsapp --consume"
        })),
    )
}

async fn zernio_webhook_info() -> impl IntoResponse {
    (
        StatusCode::METHOD_NOT_ALLOWED,
        Json(json!({
            "error": "method not allowed",
            "message": "Bu uc yalnizca POST kabul eder ve X-Zernio-Signature (HMAC-SHA256) basligi ister. Tarayici adres cubugundan tetiklenemez.",
            "required_headers": {
                "Content-Type": "application/json",
                "X-Zernio-Signature": "sha256=<hex hmac of raw body>"
            },
            "simulate": "docker compose exec -u dev app php artisan webhooks:simulate --channel=whatsapp --consume"
        })),
    )
}

async fn health(State(state): State<Arc<AppState>>) -> impl IntoResponse {
    let mut conn = state.redis.clone();

    match redis::cmd("PING").query_async::<String>(&mut conn).await {
        Ok(_) => (
            StatusCode::OK,
            Json(json!({ "status": "ok", "redis": "up", "queue": state.queue })),
        ),
        Err(error) => (
            StatusCode::SERVICE_UNAVAILABLE,
            Json(json!({ "status": "degraded", "redis": "down", "error": error.to_string() })),
        ),
    }
}

async fn zernio_webhook(
    State(state): State<Arc<AppState>>,
    headers: HeaderMap,
    body: Bytes,
) -> impl IntoResponse {
    if let Err(reason) = verify_signature(&headers, &body, &state.secret) {
        warn!("rejected webhook: {reason}");
        return (
            StatusCode::UNAUTHORIZED,
            Json(json!({ "error": reason })),
        );
    }

    let payload: ZernioWebhook = match serde_json::from_slice(&body) {
        Ok(payload) => payload,
        Err(error) => {
            warn!("invalid payload: {error}");
            return (
                StatusCode::BAD_REQUEST,
                Json(json!({ "error": format!("invalid payload: {error}") })),
            );
        }
    };

    let envelope = match payload.into_envelope() {
        Ok(envelope) => envelope,
        Err(error) => {
            warn!("unsupported payload: {error}");
            return (
                StatusCode::UNPROCESSABLE_ENTITY,
                Json(json!({ "error": error })),
            );
        }
    };

    let serialized = match serde_json::to_string(&envelope) {
        Ok(serialized) => serialized,
        Err(error) => {
            error!("failed to serialize envelope: {error}");
            return (
                StatusCode::INTERNAL_SERVER_ERROR,
                Json(json!({ "error": "failed to serialize envelope" })),
            );
        }
    };

    let mut conn = state.redis.clone();
    match redis::cmd("LPUSH")
        .arg(&state.queue)
        .arg(&serialized)
        .query_async::<i64>(&mut conn)
        .await
    {
        Ok(_) => {
            info!(
                channel = %envelope.channel,
                integration = ?envelope.integration_id,
                account = ?envelope.account_id,
                conversation = %envelope.conversation_id,
                "queued inbound message"
            );
            (
                StatusCode::ACCEPTED,
                Json(json!({ "status": "queued", "queue": state.queue })),
            )
        }
        Err(error) => {
            error!("redis push failed: {error}");
            (
                StatusCode::SERVICE_UNAVAILABLE,
                Json(json!({ "error": "queue unavailable" })),
            )
        }
    }
}

fn verify_signature(headers: &HeaderMap, body: &[u8], secret: &str) -> Result<(), String> {
    if secret.is_empty() {
        return Ok(());
    }

    let header = headers
        .get("x-zernio-signature")
        .and_then(|value| value.to_str().ok())
        .ok_or_else(|| "missing x-zernio-signature header".to_string())?;
    let provided = header.strip_prefix("sha256=").unwrap_or(header);

    let mut mac = HmacSha256::new_from_slice(secret.as_bytes()).map_err(|e| e.to_string())?;
    mac.update(body);
    let expected = hex::encode(mac.finalize().into_bytes());

    if constant_time_eq(expected.as_bytes(), provided.as_bytes()) {
        Ok(())
    } else {
        Err("signature mismatch".to_string())
    }
}

fn constant_time_eq(left: &[u8], right: &[u8]) -> bool {
    if left.len() != right.len() {
        return false;
    }

    let mut diff = 0u8;
    for (a, b) in left.iter().zip(right.iter()) {
        diff |= a ^ b;
    }

    diff == 0
}

#[derive(Deserialize)]
struct ZernioWebhook {
    #[serde(default = "default_event")]
    event: String,
    #[serde(default)]
    integration_id: Option<i64>,
    #[serde(default)]
    account_id: Option<String>,
    #[serde(default)]
    account: Option<String>,
    channel: String,
    conversation: ZernioConversation,
    message: ZernioMessage,
}

#[derive(Deserialize)]
struct ZernioConversation {
    id: String,
    contact: ZernioContact,
}

#[derive(Deserialize)]
struct ZernioContact {
    id: String,
    name: Option<String>,
    phone: Option<String>,
    username: Option<String>,
}

#[derive(Deserialize)]
struct ZernioMessage {
    id: String,
    #[serde(rename = "type", default = "default_content_type")]
    content_type: String,
    text: Option<String>,
    media_url: Option<String>,
    timestamp: Option<String>,
}

impl ZernioWebhook {
    fn into_envelope(self) -> Result<Envelope, String> {
        let channel = self.channel.to_lowercase();

        if !matches!(
            channel.as_str(),
            "whatsapp" | "instagram" | "telegram" | "facebook" | "web"
        ) {
            return Err(format!("unsupported channel: {}", self.channel));
        }

        let account = self
            .account_id
            .or(self.account)
            .filter(|value| !value.trim().is_empty());

        if self.integration_id.is_none() && account.is_none() {
            return Err("missing integration_id, account_id or account".to_string());
        }

        Ok(Envelope {
            provider: "zernio",
            event: self.event,
            received_at: Utc::now().to_rfc3339(),
            channel,
            integration_id: self.integration_id,
            account_id: account,
            conversation_id: self.conversation.id,
            contact: ContactEnvelope {
                external_id: self.conversation.contact.id,
                name: self.conversation.contact.name,
                phone: self.conversation.contact.phone,
                username: self.conversation.contact.username,
            },
            message: MessageEnvelope {
                external_id: self.message.id,
                content_type: self.message.content_type.to_lowercase(),
                body: self.message.text,
                media_url: self.message.media_url,
                sent_at: self
                    .message
                    .timestamp
                    .unwrap_or_else(|| Utc::now().to_rfc3339()),
            },
        })
    }
}

#[derive(Serialize)]
struct Envelope {
    provider: &'static str,
    event: String,
    received_at: String,
    channel: String,
    #[serde(skip_serializing_if = "Option::is_none")]
    integration_id: Option<i64>,
    #[serde(skip_serializing_if = "Option::is_none")]
    account_id: Option<String>,
    conversation_id: String,
    contact: ContactEnvelope,
    message: MessageEnvelope,
}

#[derive(Serialize)]
struct ContactEnvelope {
    external_id: String,
    name: Option<String>,
    phone: Option<String>,
    username: Option<String>,
}

#[derive(Serialize)]
struct MessageEnvelope {
    external_id: String,
    content_type: String,
    body: Option<String>,
    media_url: Option<String>,
    sent_at: String,
}

fn default_event() -> String {
    "message.received".to_string()
}

fn default_content_type() -> String {
    "text".to_string()
}
