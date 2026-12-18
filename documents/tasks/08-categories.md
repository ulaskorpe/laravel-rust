docker exec -u dev -w /var/www/laravel/laravel laravel-rust-app php artisan migrate

category yapısı geliştirilecek : 

bütün verilere uygulanabilecek mümkün olduğunca esnek bir category yapısı düşünüyorum. daha önce geliştirdiğim yapıyı category modelini incele , bunu değiştirerek yeni projeye taşıyacağız nasıl değiştireceğimi anlatıyorum .

categorytype isimli bir entity daha yarattım bu şekilde customer company ve website özel category tipleri yaratılabilecek 
ancak içinde hiç kayıt yoksa silinebilir - bu işlemleri de sonraki aşamalarda custom role tiplerine bağlayacağız  - 
cat : category kısaltması olarak kullanıyorum .

category_type model  {
    id PK
    customer_id, FK
    company_id , FK
    website_id ,  FK 
    name : string required 
    active : boolean - false yapıldığında bağlı tüm category kayıtlarıda false , ya da tam tersi 
    timestamp & softdelete

}


category eski model : 
    protected $fillable = ['name', 'icon','show','description','count','slug','parent_id','type','product_count'
    ,'promoted','customer_id','website_id'];


category yeni model  {
    id PK
    category_type_id : FK
    name :  json  , seçili category_type.website[languages] array ne seçilmiş ise o lang için veri girilmeli
             { tr:  "kategori #1", en : "first category " ...} 
    slug :  json , slugify names and auto fill on create update , observer job 

    icon : int nullable ,  media.id  media kaydı ile related 
    active : boolean 
    description : string nullable
    count : int required kendi üst kategorisindeki (parent_id) sırasını belirler , default 1 
    parent_id   :  int default  0  ,  category modeli recursive bir yapıda olmalıdır , parent_id = 0 üst kategorisi olmayan kaydı ifade eder , her  kaydın altına sınırsız cat eklenebilir , ağaç yapısı sınırsız uzayabilir 
    
    solar system > earth > turkiye > istanbul > kadıköy > hasanpasa mh > A sokak > B apt > C daire > X oda > Y çekmece ...

    type_id : FK  related with category_type 

    product_count : int default 0 - shows how many records related to this cat 

    timestamp & softdelete


}


sol menüde , users link companies altına websites üzerine taşı , 
categories link Tags/etiketler üzerine gelmeli ,  bu alt linkleri olan bir bağlantı olacak 
 - kategori tipleri 
 - kategoriler 
 

pages/Categories klasöründe vue dosyalarını oluştur, 

Roles: 
sudo : tüm customers cat types herşeyi görür yönetir siler , sadece  bağlı kayıt bulunan kayıtları silemez
admin : sadece customer_id e ait types & cats  yönetebilir + sadece  bağlı kayıt bulunan kayıtları silemez
user :  types göremez , kendine atanmış websites ile related cats  görebilir , create update yapabilir ama silemez 


category types ve categories listelerini create + update formlarını yukarıdaki yapıya göre hazırla 


