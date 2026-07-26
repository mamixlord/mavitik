# NVIDIA API Destekli PHP Kodlama Aracı

Veritabanı gerektirmeden çalışan, NVIDIA'nın OpenAI uyumlu API uç noktasını kullanan modern bir AI kodlama arayüzü.

## Kurulum

1. Dosyaları PHP 8.0+ ve cURL eklentisi etkin bir hostinge yükleyin.
2. Web sunucusunun PHP session yazma dizinine erişebildiğini doğrulayın.
3. `index.php` sayfasını açın, NVIDIA API anahtarınızı girin ve kaydedin.

API anahtarı diske veya tarayıcı depolamasına yazılmaz; yalnızca sunucu tarafındaki PHP session içinde saklanır. Sohbet geçmişi de session içinde tutulur.
