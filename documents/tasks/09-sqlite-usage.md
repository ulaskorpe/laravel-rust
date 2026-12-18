## docker exec -u dev -w /var/www/laravel/laravel laravel-rust-app composer require spatie/laravel-activitylog

faz #1  TAMAMLANDI

db üzerinde sadece statik veri tutan tablolar var bunları mysql db den sqlite db içerisine taşımak istiyorum 

başta counters  > sayaçlar bu ayrı bir counters_db sqlite dosyasında olabilir 
modeli de direkt bu db ye bağlayalım 

eski projeden Country > City > Town > Distinct > Neighborhoods  modellerini ve tablolarını taşıdım , bunun için bir location_db.sqlite yaratıp  onun içine dataları çekeceğz ve buradan kullanılacak 

bu tür massive ve enum datalar için böyle bir yol izlenecek  

CounterSeeder ve LocationSeeder dosyalarını oluşturdum , mysql db den oku >> sqlite db yaz 

bir sonraki adımda activity log entegrasyonu yapacağız Spatie Laravel Activitylog.  paketi kurulacak activity_log table inanılmaz boyutlara ulaşabiliyor bu yüzden bunu da mysql den ayıracağız 

faz #2 

calendar tablosunu unutmuşuz, bunun için de calendar_db.sqlite oluştur ve Calendar.php modelini de bu dbye bağla,  eski projeden aynı modeli taşıdım  , aynı şekilde kullanılacak 

laravel-activitylog package kurdum , ama activity_log tablosu mysql de oluşmadı , bu package functional hale getirelim 

sadece sudo role tarafından görünebilen bir link grubunun içine (bu link grubunu dashboard un hemen altına yerleştir) 

System Data >  locations >  countries , cities , towns , distincts , neigborhoods  

bunun list & crud işlemlerini yap  - vue dosyaları pages altında SystemData klasöründe olacak

locations ile aynı hizada counters / sayaçlar  linki yine counter list & crud 

