
IMAGES - resim dosyaları kullanımı :  

bu panel ilk versionda N tane websites data sağlamak amacı ile yapıldı ,  ilgili veriyi aynı db den çekebiliyordum ancak image resim dosyaları için farklı bir yol geliştirdim , çünkü resimleri db den çekemem sadece url yada image name çekebilirim ,  

bende başka bir laravel projesini images.krpweb.com  gibi bir subdomaine kurdum , önyüzü olmayan bu proje sadece image upload ve get image isteklerine yanıt veriyor. resimleri yükleyen ve gösteren projenin kodunu images-project  klasörü altına taşıdım.

Route::get('/media/{id}', [MediaController::class, 'show'])->name('media.show');

route resim çekmek ile ilgili çalışıyor , aynı controller içindeki    public static function uploadToImageServer fonksiyonu da formlardan gelen image dosyasını image server ın storage a atıyor ve media tablosuna yazıyor 

1. Media.php modelini incele , bunun aynısını yeni versiyona oluşturalım , migration ile birlikte ( post_id takılma , bu daha sonra oluşturacğım Post entity ile ilgili ) 
2. mediacontroller ile user ( yetkisi dahilinde )  , websitesi için banner logo ve dosyaları storage a upload edebilecek, 
bu işlem auth dahilinde ,  storage da eskisi gibi her customer için slug name ile bir directory , bunun altında websitesinin domain adı ile başka bir klasör ve içine Ym ( 202612 gibi ) bir klasör daha eklenip resimler bunun içine upload edilecek 
3. mediacontroller , image server ın yaptığı işi yapacak , 
Route::get('/media/{id}', [MediaController::class, 'show'])->name('media.show');    bu public alan dışarıdan erişilebilecek 
id verilen resmin webden erişim yolunu dönecek 
4. resim yüklenirken site özelinde thumbs oluşturmak gerekebilir ,  default 200x200 bir thumb oluşturuyorum bunu biraz geliştirerek
website bazında farklı ölçüler tanımlamak istiyorum , bunun için websites modeline site_settings diye bir json alan daha ekle ,
5.  artık  2. bir image server kullanmayacağım ,  tüm işlem bu panel üzerinde yapılacak , örneğin websitesinin logo banner suspended underconstruction banner gibi dosyalar bu şekilde kullanılacak


HGH-tGxa-CWLM-te8vH