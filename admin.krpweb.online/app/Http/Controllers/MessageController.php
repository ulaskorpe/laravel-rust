<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    private function isReadColumnUsesDatetime(): bool
    {
        $columnType = Schema::getColumnType('messages', 'is_read');

        return in_array($columnType, ['datetime', 'timestamp', 'datetimetz', 'timestamptz'], true);
    }

    /**
     * Kullanıcılar arası mesajlar: gelen ve giden sekmeleri.
     * /inbox route ile çalışır.
     */
    public function index()
    {
        $userId = Auth::guard('admin')->id();
        if (!$userId) {
            return redirect()->route('admin-login');
        }
        $sessionCustomerId = session('customer_id');

        $incoming = Message::with(['fromUser', 'toUser'])
            ->where('to_user_id', $userId)
            ->whereNull('to_deleted')
            ->orderByDesc('created_at')
            ->get();

        $outgoing = Message::with(['fromUser', 'toUser'])
            ->where('from_user_id', $userId)
            ->whereNull('from_deleted')
            ->orderByDesc('created_at')
            ->get();

        $composeUsers = User::where(function ($q) use ($sessionCustomerId) {
                $q->where('role_id', 1);
                if ($sessionCustomerId) {
                    $q->orWhere(function ($sq) use ($sessionCustomerId) {
                        $sq->where('customer_id', $sessionCustomerId)
                           ->where('role_id', 2);
                    });
                }
            })
            ->where('id', '!=', $userId)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin_panel.inbox.index', [
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'composeUsers' => $composeUsers,
            'selectedLink' => 'inbox',
        ]);
    }

    /**
     * Yeni mesaj gönder (AJAX / saveV3).
     */
    public function store(Request $request)
    {
        $userId = Auth::guard('admin')->id();
        if (!$userId) {
            return response()->json(['status' => 'error', 'message' => __('messages.unauthorized')], 401);
        }
        $sessionCustomerId = session('customer_id');

        $validator = Validator::make($request->all(), [
            'to_user_id' => ['required', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'system_message' => ['nullable', 'in:0,1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $toUser = User::where('id', $request->to_user_id)
            ->where(function ($q) use ($sessionCustomerId) {
                $q->where('role_id', 1);
                if ($sessionCustomerId) {
                    $q->orWhere(function ($sq) use ($sessionCustomerId) {
                        $sq->where('customer_id', $sessionCustomerId)
                           ->where('role_id', 2);
                    });
                }
            })
            ->where('id', '!=', $userId)
            ->first();

        if (!$toUser) {
            return response()->json([
                'status' => 'error',
                'message' => __('messages.invalid_recipient'),
            ], 422);
        }

        try {
            $unreadValue = $this->isReadColumnUsesDatetime() ? null : false;

            if (!env('DEMO_MODE')) {
                Message::create([
                    'from_user_id' => $userId,
                    'to_user_id' => $toUser->id,
                    'customer_id' => $sessionCustomerId,
                    'subject' => $request->subject,
                    'message' => $request->message,
                    'system_message' => (bool) $request->boolean('system_message'),
                    'is_read' => $unreadValue,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => __('messages.success_sent'),
                'data' => ['redirect' => route('inbox.index')],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Müşteriye bağlı role_id=2 kullanıcılarını döner (AJAX).
     */
    public function getUsersByCustomer($_customer_id)
    {
        $userId = Auth::guard('admin')->id();
        $sessionCustomerId = session('customer_id');
        $users = User::where(function ($q) use ($sessionCustomerId) {
                $q->where('role_id', 1);
                if ($sessionCustomerId) {
                    $q->orWhere(function ($sq) use ($sessionCustomerId) {
                        $sq->where('customer_id', $sessionCustomerId)
                           ->where('role_id', 2);
                    });
                }
            })
            ->when($userId, function ($q) use ($userId) {
                $q->where('id', '!=', $userId);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($users);
    }

    /**
     * Mesaj detay modal açıldığında okundu işaretle (is_read = now).
     * Sadece alıcı (to_user_id) bu mesajı okuyabilir.
     */
    public function markAsRead($message_id)
    {
 
        $message = Message::find($message_id);

        if(!$message){
            return response()->json(['status' => 'error', 'message' => __('messages.message_not_found')], 404);
        }

        $userId = Auth::guard('admin')->id();
        if (!$userId || $message->to_user_id != $userId) {
            return response()->json(['status' => 'error', 'message' => __('messages.unauthorized')], 403);
        }

        if (!env('DEMO_MODE')) {
            $readValue = $this->isReadColumnUsesDatetime() ? now() : true;
            $message->update(['is_read' => $readValue]);
        }

        return response()->json(['status' => 'success']);
    }

    public function delete($message_id, $box)
    {
        $message = Message::find($message_id);

        if (!$message) {
            return response()->json(['status' => 'error', 'message' => __('messages.message_not_found')], 404);
        }

        $userId = Auth::guard('admin')->id();
        if (!$userId) {
            return response()->json(['status' => 'error', 'message' => __('messages.unauthorized')], 403);
        }

        if ($box === 'incoming') {
            if ($message->to_user_id != $userId) {
                return response()->json(['status' => 'error', 'message' => __('messages.unauthorized')], 403);
            }

            if (!env('DEMO_MODE')) {
                $message->update(['to_deleted' => now()]);
            }
        } elseif ($box === 'outgoing') {
            if ($message->from_user_id != $userId) {
                return response()->json(['status' => 'error', 'message' => __('messages.unauthorized')], 403);
            }

            if (!env('DEMO_MODE')) {
                $message->update(['from_deleted' => now()]);
            }
        } else {
            return response()->json(['status' => 'error', 'message' => 'Invalid box type'], 422);
        }

        return response()->json(['status' => 'success']);
    }
}
