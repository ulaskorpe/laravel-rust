WebSite içerikleri - content 
bir önceki version da post olark adlandırdığım bu entity Content olarak anılması daha mantıklı ,
bir content herhangi bir şey olabilir , blog ,yazı , slider , galeri vb , max esnek bir yapı kurmak istiyorum 

bu yüzden önce contentType entity oluşturmakla başlıyoruz , Type.php modelini eski versionda incele 
buna benzer bir yapı olacak , kullanılmayan alanları çıkaracağım 
aşağıda eski kullanımı var 

    protected $fillable = [ 
        'customer_id',   // bunu company id  olarak değiştir , login olan user a ait olan company ile etikelenmiş data list
        'website_id',  // company e ait hangi website a ait content type 
        'name', // buna gerek yok 
        'title',  //  json tipinde {"en": "Homepage", "tr": "Anasayfa"}  en ve tr  - required 
        'description',   //  json tipinde {"en": "Homepage", "tr": "Anasayfa"}  en ve tr 
        'slug',  // buna gerek yok  - runtime slugify edilir 
        'fields',

/**
fields sitede kullanılacak bu veri tipinin içermesi gereken alanları listeler ;

eski veri örneği : 
'title','content','keywords','description','prologue','count','lang'
bu alan artık json tipinde olacak , 

aslında bunlar post modelinin fieldlarına doğrudan karşılık gelir :
Post.php modelini incele , şu anki hali: 
    protected $fillable = ['title','second_title','third_title',
    'content','content_2' ,'type_id'
    ,'keywords','description'
    ,'prologue','link','count' ,'image','youtube_video','video','priority','view_count',
    'lang','show_post','show_home','category_id' ,'customer_id','website_id','copied','view_untill'];

burada veri tekrarından ve tablonun ağırlaşmasından  kaçınmak için yapıyı sadeleştirmek istiyorum 
content alanları bu tablodan >> post_contents tablosuna taşınacak ( sonraki iş )
post (artık content) modelinin dizaynı bir  sonraki aşama olacak şimdilik sadece contentType modeli için crud yapacağız 
fields alanındaki json data uygun content için form yapısını oluşturmak için kullanılacak - create ve update 



 */ 



        'single', // true /false :  bu içeriğin tek olup olmadığını gösterir - blogs false iken aydınlatma metni true ( yani tek)
        
        'children', // buna gerek yok kategorilendirmek için kullanmıştım 
        'active', // true false 
        'has_keywords', // true/false ;  içerikler keywords ile birbirine ilişkilendirilebilir - keyword başka bir yapı 
        
        'has_images', // true false ,  content has related media records - sort by media.count 
        'resize_array', // json type : yüklenen resimlerin ne şekilde ölçeklendireleceğini gösterir (has images false ise bu alan null olur form da gösterilmez ) 

        'show_in_menu', // true false  - bu content türünün linkinin sol menüde görünüp görünmeyeceğini gösterir 
        'count', // show in menu true ise görünür - bir anlamı var , sol menude sırasını / order belirler  
        'icon', //  sol menüde harici bir icon kullanılabilr - pi pi-fw pi-home layout-menuitem-icon  gibi bir class atanabilr 
        'share_sm' // true false , bu tipteki content gösterimde sosyalmedya share icons içerir 
    ];

 
 bu bilgiler ışığında , sudo ve admin roles için , sol menüde bir content types/ İçerik Türleri  link ekle
 views altında ContentTypes klasörü oluşturdum vue views burada tutulacak 

 create ve update forms modal değil ayrı bir sayfa olacak  


 faz #2  


create form içinde sadece sudo customer seçebilir , seçtiğinde bağlı companies listelenir ( daha önce companies select disabled) , company seçildiğinde websites select enabled ve içinde companies websites listelenir 

title > titles  ( türkçesi başlıklar ) 
tr : input
en : input   altalta gelmeli  , description kaldır 

type property alanları switches {

Tek içerik > Tekil içerik , Anahtar kelime ile ilişkilendir > etiketler ile ilişkilendir , Görseli > görselleri  şeklide ifadeleri değiştirelim  olan 6 property kalmalı 

bu şekilde , switch olarak ,    seo keywords & description alanları 

prologue (önsöz) , dil seçenekleri , görünürlük bitişi  ekleyelim  bunlar default olarak true  olacak 

eğer tekil içerik false ise sıralama (öncelik)  switch görünür olacak , aynı tipte contents  arasındaki sırasını gösteren veri olarak kullanılacak 

}

gerçek content alanları  {

içerik formu >> içerikler  

alan ekle  +   mantığın güzel  olmuş  

ancak burada 3 seçenek olması yeterli  , metin (input ) , içerik / content ( textarea ) , embed (gömülü video) youtube_video değil sadece , + 
3 tip content başına içerik adını girebileceği bir input yerleştir required , örneğin 2.başlık , önsöz , alttaki yazı gibi bir isim yazsın , + ekle tıklandığında yine aynı şekilde çalışacak 



}

son olarak menude göster property true ise menü sırası ve menü icon gösteriliyor  , 
sıra number input - ancak serbest olarak 323423 gibi sayı girilebiliyor , oysaki yeni type eklenirken ,eklenilmek istenilen websitesine ait kaç tane show_menu = true olan type kaydı var ( diyelim 4 )  max 5. sıraya ekleyebilir , bu bir select olmalı  , 3. sıraya eklediğinde de aynı website_id ait contenttype kayıtları sırası güncellenmeli 

menu icon örnek olarak pi-home değil de pi kütüphanesini gösteren bir select - autocomplete kullanılabilirse süper olur ,
hatta seçili icon da uygun şekilde görüntülenebilir 



