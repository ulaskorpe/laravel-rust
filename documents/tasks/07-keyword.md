keywords tablosunu eski projeden yeni db ye taşıdım 
alanları :
id
customer_id :  her user kendi customer a ait keyword kullanabilir 
name 
slug - slugify(name) otomatik oluşur - customer id için unique olmalı 
approved - true/false  sudo ve admin roles onaylayabilir , bir user sadece kullanır yeni keyword eklerse approve sudo/admin tarafından approve edilmelidir 
timestamp & softdelete 

buna uygun model oluşturdum içini doldur , eski projede örneği var 
keywordcontroller da oluşturdum keyword fonksiyonları burada tutulacak 


keywords kayıtlara keywordables pivot table ile bağlanacak , bunun için bir model yaratmaya gerek yok sanırım 

keywordables tablosunda 

id PK  
keyword_id FK 
model_id 
model :  Content  , User ya da başka bir model 
timestamp & softdelete   : gerekli değil  

bu şekilde content ve diğer kayıtlar ile ilişkilendirilecek 

content update : keywords tab içinde yeni etiket eklenebilecek  - sudo / admin role değilse approve a tabi 

keywords tab etkinleştirebilirsin - türkçesi anahtar kelimeler değil "etiketler" olarak kullanılacak 



bu tab içinde autocomplete multi select bir input olacak , sudo/admin approved = 0 etiketleri de görebilir ama user sadece approved = 1 etiketleri görür ( aynı customer a ait olan )

bir kayıt için aynı etiket 2. kez eklenemez 

keyword select input altında  , seçili kayda ait eklenmiş etiketler görüntülenecek , confirm ile silinebilir olacak ( silindğinde sadece keywordables tablosundan silinir )


sol menüye keywords / etiketler linki ekle  
burada customer a ait keywords listesi görünecek , anahtar kelime ile filter olabilir 
yeni keyword için basit bir form modal yeterli 
sudo / admin role etiket eklediğinde approved = 1  ,  sildiğinde keywordables kayıtları da silinir , approved = 0 olan keywords görebilir ( bunun için "N onay bekleyen etiket" btn  ayrı bir filtre yerleştir ) keyword ile attached kayıt sayısını da göster 
user role keyword eklerse approved = 0 olarak kaydedilir 

create işleminde slug otomatik oluşur

##YAPILANLAR

- `keywords` kaydı müşteriye ait. Slug, addan otomatik üretiliyor ve aynı müşteride ikinci kez açılamıyor. Başka bir müşteri aynı slug'ı kullanabiliyor.
- Süper yönetici ve yönetici etiket ekleyince kayıt onaylı açılıyor. Kullanıcı ekleyince onay bekliyor. Onayı süper yönetici ve yönetici verebiliyor.
- Sol menüde **Etiketler** var. Liste müşterinin etiketlerini gösteriyor, ada göre süzülüyor ve her etiketin bağlı kayıt sayısını yazıyor. Yeni etiket için kısa bir form penceresi var.
- Yönetici listesinde **N onay bekleyen etiket** düğmesi yalnızca onaysız kayıtları açıyor. Etiket silinince `keywordables` bağları da siliniyor. Kullanıcı onaysız etiketleri bu listede görmüyor.
- İçerik formunun etiket sekmesi açık. Çoklu seçim, yazdıkça aynı müşterinin etiketlerini öneriyor. Yönetici onaysız etiketleri de görüyor; kullanıcı yalnız onaylıları görüyor. Yeni bir ad Enter ile eklenebiliyor.
- Bir içeriğe aynı etiket ikinci kez bağlanamıyor. Seçili etiketler alanın altında duruyor ve onayla yalnız `keywordables` satırından kalkıyor. İçerik silinince de yalnızca o bağ siliniyor.
- Bağ tablosu `keywordables`: `keyword_id`, `model_id`, `model` (Content). Ayrı bir pivot modeli yok. 
