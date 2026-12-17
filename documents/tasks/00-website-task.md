krp-admin.md  dosyasını oku girizgahı oraya yazdım 

@admin.krpweb.online/app/Models/WebSite.php   modelini  incele , buna ait bir migrationda olmalı  , 
eski projenin views\admin_panel\website  klasöründe eski projeye ait blade dosyaları var , yeni version da pages altında WebSites  isimli bir klasör oluşturdum , website sonuçta başka bir entity 
website kaydı customer_id  değil company_id ile company bağlı olacak ,  
sudo   tüm websites görebilir + crud , customer sadece kendine ait companies ait websites erişebilir 
user  sadece kendine atanmış  websites görebilir , bunun için 
website modeline allowed_users isimli bir json alan ekleyelim ve bunun içinde company e ait users id  tutulacak , user role sahip kullanıcılar yalnızca kendilerine atanmış  website görebilirler , user role website ekleyemez ama website data güncelleyebilir 

@WebSite.php (31-39) 

bunun gibi data , website  için migration model ve controller oluşturdum  eski görünümü paylaşıyorum , view dosyasında da bulabilirsin 
görünümü de paylaştım  buna benzer şekilde yapıyı kur 




// ulas.korpe : $2y$12$ZXUb0/gq82FKbyeiF/EqieIfwXMv6JWLGn2SERuMjPJI.YS4Tu1TO
    //$2y$12$c217.SiLLbULNK6YdfmRYee82.NS6/U1g8ifey/5XfeAfUiO84gwy     /  1602626