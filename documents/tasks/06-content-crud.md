dün content_types ile başlamış ,  content modelini  ve bağlı content_items oluşturmuştuk ,  bugün content listesini ve formlarını yapacağız ,  

- ara not :  content_type eklenirken eğer tekil - single = true seçilmiş ise , aynı isimde bağlı website seçili lang a ait content kayıtları ekle örneğin , hakkımızda - about us isimli bir tekil content_type eklendi ve eklenen website tr+en 2 dil seçilmiş  , başlığı - title -  , tr ve en başlıkları kullanarak 2 adet content kaydı eklenecek , content type single = true olan content kayıtları silinemez - bunu contenttypeobserver ile yap  - created (ContentType ... ) işleminde

önce listenin üzerine {content_type.name }  ekle yazan bir btn ekle  , create formuna gidecek 
eğer content_type=single ise böyle bir btn olmayacak   ve create işlemine izin verilmeyecek 




create form :  üstte datanın künyesi olacak customer > company > website > content_type 

bu form 3 tab olacak , info , images (type içinde has_images = true ise) , keywords  (type içinde has_keywords= true ise )

info : 

başlık title required  

bunun altında content_type fields alanında fields a göre yeni alanlar oluşturulacak 
text alanları wyswyg editör tipinde , 
input alanları düz text input 
video için sadece youtube id kabul edilecek , id girildiğinde geçerli olup olmadığını kontrol et , video preview göster 
content kısmındaki data required değil  

bunun altında content type içinde true olan değerlere göre properties gösterilecek 

type.has_seo = true ise , keywords & description eklemek için input ve text alanı ekle (wyswyg değil)
type.has_lang = true ise , website lang seçenekleri neyse onu içeren bir select ( tr, en , ru ...)
type.has_link = true ise , valid bir url girmesi ya da null bırakması gerekiyor

type.has_view_untill = true ise , bir datepicker koy , seçilen date > today olması gerekiyor 

en altta sıralama select olacak ( type.single = false ise )  ,  bir type a ait kaç adet kayıt varsa (N) , create formunda N+1 kayıt tersten sıralanarak görüntülenecek , 4 blog var 5. eklemek istiyorum 5 default seçili ancak 2. sıraya ekledim o zaman sıra güncellenecek 

images tab : (type.has_images=true ise enabled else disabled)
çoklu resim yükleme tool ekle , resimler seçildikten sonra preview a düşecek ve kaldır btn olacak ,
admin.krpweb.online  eski proje içinde resources / views / admin_panel / content / post_images.blade.php dosyasını incele burada bir örneği var bunun aynısını uygulayabilirsin 
resimler yine aynı şekilde - storage altındaki customers / website /Ym klasörüne - yüklenecek - dün yapmıştık bu projedeki MediaController incele  , hatta resim yükleme işlerinin tamamı için , bir mediaservice oluşturup fonksiyonun tek kapıya indirebiliriz ,  
ve resimler yüklenince aynı şekilde görüntülenecek  
şunu sorabilirsin : henüz olmayan bir content için nasıl resim / media kaydı eklenecek ?  sonuçta content.id gerekli (media tablosunda post_id olrak geçiyor gerçi )
bu sayfa bütünüyle tek bir form olacak - post işlemi önce content kaydını ekleyecek oluşan content.id kullanılacak 

keywords tab :  type.has_keyword = true ise enabled göster şu an içi boş bunu ayrı bir keywords task olarak yapacağız 



##YAPILANLAR

- Tekil bir içerik türü kaydedilince, sitenin seçili her dili için bir içerik açılıyor. Başlık, türün o dildeki adından geliyor. Bu kayıtlar silinemiyor ve listeye ekle düğmesi çıkmıyor; oluşturma isteği de reddediliyor.
- Diğer türlerin listesinde **{tür adı} ekle** düğmesi var. Formun üstünde müşteri, şirket, site ve içerik türü yazıyor.
- Form üç sekme: Bilgi, Görseller, Anahtar kelimeler. Görseller ve anahtar kelimeler, türde kapalıysa seçilemiyor. Anahtar kelimeler sekmesi boş bırakıldı.
- Bilgi sekmesinde başlık zorunlu. Türün alanları tipe göre açılıyor: yazı görsel editör, kısa alan düz metin, video yalnızca YouTube kimliği. Kimlik geçerliyse önizleme çıkıyor. Alan zorunlu işaretli değilse boş bırakılabiliyor.
- Türde açıksa anahtar kelime ve açıklama, site dilleri, bağlantı ve son gösterim tarihi de bu sekmede. Son gösterim bugünden sonra olmalı. Sıra listesi mevcut kayıt sayısının bir fazlası kadar ve tersten duruyor; varsayılan en son sıra. Daha öne alınırsa diğer kayıtların sırası kayıyor.
- Görseller formla birlikte gidiyor. Önce içerik kaydı açılıyor, sonra görseller `customers / site / yıl-ay` klasörüne ve media tablosuna bu kaydın numarasıyla yazılıyor. Seçilen görseller kayıttan önce önizlenip kaldırılabiliyor. Tüm resim yüklemeleri `MediaService` üzerinden geçiyor. 