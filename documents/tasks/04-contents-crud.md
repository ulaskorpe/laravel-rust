1 - content modeli oluşturacağız ,  content_type_id  ile content_type , website_id  ile website related olacak ,

modeldeki alanlar 
id : PK 
 protected $fillable = [
    'title',
    ,'content_type_id'
    ,'keywords', - nullable seo için kullanılır
    'description' - nullable seo için kullanılır
    ,'link', -  bunu content type formları ve yapısında unuttuk , bir property olark ekle has link 
    'count' , - kendi type içindeki sırasını belirler 
    ,'view_count', - görüntülenme sırası int default 0 
    'lang', - enum en ve tr olabilir 
    'show_post',
    ,'website_id',
    'copied', - true/false 
    'view_untill' - son gösterim tarihi type property ile related
    ];

    + timestamp  & softdelete 
 
2 - content_items  related entity olutşurulacak 

model alanları :

id  - PK 
content_id  FK 
content_type_id : uuid ,   burada bir eksik var - content_type.fields a eklenilen content alanları ile ilişkilendirilecek örneğin bu alan silindiğinde bağlı content_items da silinmeli , bu yüzden eklenen her field kaydı için id : uuid şeklinde bir değer ekleniyor olmalı { id : uuid ,  name : prologue  , type : text , required : false } gibi 

content :  long text olabilir buraya yazı metin yada enbed video gelebilir 

    + timestamp  & softdelete 


3 -  bağlı kaydı bulunan content type silinemez , delete icon disabled olmalı üzerine gelince N kayıt ile ilişkilendirilmiş  hint gösterilmeli 

4- sol menüde içerikler / content isimli bir açılır kapanır menü grubu eklenecek ,  login olan kullanıcı birden fazla website görebiliyorsa bu websites herbiri ayrı bir açılır kapanır menü grubu olarak içerik grubunun altında listelenecek 
; ancak user has 1 company , company has 1  website ,  o zaman sadece o website klasörü oluşturmaya gerek yok  

bir website klasörü altında ona ait content types listesi görüntülenecek , 

website ait içerik başlıkları ( content types , show_in_menu = true olanlar, sort sırasına göre ve seçili icon ile alt listelenecek )



