dashboard içinde en üstte grafik ile göstermek istediğim counter datası , 
counter model oluşturdum eski projedeki counter modelinden tek farkı customer_id > company_id 
olarak değişecek , 
dashboard içinde görünecek veri dashboardcontroller içinden gelecek ,  
counter datayı çizgi graph ile göstermek istiyorum ,  sudo customer filtresi uygulayabilecek ,
admin role sadece kendine ait customer ve bağlı companies filtreleyecek 
user role sadece kendine ait company ve atanmış olduğu sitelerin verisini görebilecek 
bunlar graph üzerinde filtreler ile gösterilecek - ayrıca tarih aralığı daterangepicker ile de filtrelenebilecek 

dashboard verisi için cache kullanılacak ,  kullanıcı login olduğnda bu veri yeniden oluşacak, logout ile bu cache silinecek , 
header alanın dark/light seçimi soluna refresh btn ekle bu dashboard cache verisini yeniden oluşturacak  




## YAPILANLAR

- `counters` tablosu ve `Counter` modeli eklendi. Eski modeldeki `customer_id` alanı `company_id` oldu; kayıt site (`website_id`), IP, ülke, şehir, sayı ve tarih tutuyor.
- Ziyaret verisi `DashboardController` üzerinden geliyor. Panelin en üstünde son 30 günü çizen bir çizgi grafik var: ziyaretler ve tekil ziyaretçiler.
- Süper yönetici müşteri, şirket ve site filtrelerini kullanabiliyor. Yönetici yalnızca kendi müşterisinin şirketlerini ve sitelerini görüyor. Kullanıcı yalnızca kendi şirketinde, kendisine atanmış sitelerin verisini görüyor. Tarih aralığı da filtreleniyor.
- Grafik verisi kullanıcıya özel önbellekte duruyor. Girişte yeniden oluşuyor, çıkışta siliniyor. Üst barda koyu/açık düğmesinin solundaki yenile düğmesi bu önbelleği baştan kuruyor.
- Kullanıcı rolü de paneli açabiliyor; sol menüde Panel bağlantısı herkese görünüyor. 
