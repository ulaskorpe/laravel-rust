bilgiler sekmesi : 

logo orjinal boyularında olmalı strech etme max width 300px 

atanan kullanıcılar - yetkili authorized admins , bunlar company e ait admin role sahip users arasından seçilmeli, all users değil  

iletişim bilgileri sekmesi :

eposta - email validation ekle 

konum :  Konum / geocode (bağlantı) şeklinde yazılmış  bunu harita üzerinden select latitute / longitude şeklinde kaydedelim  

site durum :  

yapım aşamasında için bir de bg image olacak image dosyası yüklenebilmeli  

 
 website modeline status enum değeri ekle , değerleri : online,   under_construction , maintenance_phase ( bakım aşaması ) ve suspended site olabilir  sadece super admin suspended yapabilir , bu sayfaları göstermek için  tr - en title , tr - en metin 
 ve bg image dosyasına ihtiyacım var , 

 şu an veri : 

 {
    "under_construction": {
        "text": {
            "EN": "",
            "TR": ""
        },
        "status": false
    }
}  bu şekilde ,  olmasını istediğim   - status ayrı bir enum kolon 

suspended_data json alanı

{
      "title": {
            "EN": "english title",
            "TR": ""
        },
          "text": {
            "EN": "",
            "TR": "turkish metin "
        },
        bg-image : 55 ( media-id )
}

site eğer suspended ise super admin olmayan başka bir admin / user bu durumu değiştirememeli 