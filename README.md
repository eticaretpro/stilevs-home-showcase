# GRANITE Ev Aletleri — Kurumsal Web Sitesi

Saf PHP ile yazılmış, veritabanı gerektirmeyen kurumsal tanıtım ve ürün kataloğu sitesi.
Ürünler XML kaynağından otomatik okunur ve sunucuda önbelleğe alınır.

## Gereksinimler

- PHP 7.4 veya üzeri (8.x önerilir)
- PHP eklentileri: `curl`, `simplexml`, `mbstring` (aaPanel'de varsayılan olarak kuruludur)
- Veritabanı **gerekmez**

## aaPanel kurulumu

1. aaPanel > **Website** > **Add site** ile alan adınızı ekleyin, PHP sürümünü seçin.
2. Dosyaları sitenin kök klasörüne alın (örnek: `/www/wwwroot/alanadiniz.com`):
   ```bash
   cd /www/wwwroot/alanadiniz.com
   git clone https://github.com/KULLANICI/DEPO.git .
   ```
   (Klasörde aaPanel'in oluşturduğu `index.html`, `404.html` gibi dosyalar varsa önce silin.)
3. `storage` klasörünü web sunucusunun yazabileceği hale getirin:
   ```bash
   chown -R www:www storage
   chmod -R 775 storage
   ```
4. `includes/config.php` dosyasını açıp firma bilgilerinizi, e-posta adreslerinizi ve
   (isterseniz) SMTP ayarlarınızı yazın.
5. Bulunamayan sayfalarda sitenin kendi 404 sayfası görünsün diye aaPanel > site >
   **Config** içinde `server { ... }` bloğuna şu satırı ekleyin (Nginx):
   ```nginx
   error_page 404 /404.php;
   ```
6. Arama motorları için `robots.txt` dosyasının sonuna kendi alan adınızla şu satırı ekleyin:
   ```
   Sitemap: https://www.alanadiniz.com/sitemap.php
   ```

Site, özel bir yönlendirme (rewrite) kuralı gerektirmez; Nginx ve Apache'de aynı şekilde çalışır.

## Ürünler nasıl güncellenir?

- Ürünler `includes/config.php` içindeki `feeds` listesinde yazan XML adreslerinden okunur.
- Sonuç `storage/cache/` içinde saklanır ve varsayılan olarak **6 saatte bir** kendiliğinden yenilenir (`cache_ttl`).
- XML kaynağına ulaşılamazsa site eldeki son ürünlerle çalışmaya devam eder
  (ilk kurulumda `storage/seed/` içindeki yedek kullanılır).
- Hemen yenilemek için:
  ```bash
  php cron/refresh.php
  ```
  İsterseniz aaPanel > **Cron** > *Shell Script* ile bu komutu saatlik çalıştırabilirsiniz:
  ```bash
  php /www/wwwroot/alanadiniz.com/cron/refresh.php
  ```

### Yeni marka eklemek

`includes/config.php` > `feeds` listesine yeni bir satır ekleyin:

```php
'feeds' => [
    ['key' => 'stilevs',   'url' => 'https://…/stilevs.xml',   'brand' => ''],
    ['key' => 'yenimarka', 'url' => 'https://…/yenimarka.xml', 'brand' => 'Yeni Marka'],
],
```

XML yapısı mevcut kaynakla aynı olmalıdır (`<products><product>…`). Birden fazla marka olduğunda
ürün listesinde marka filtresi kendiliğinden görünür.

## Ayarlar (`includes/config.php`)

| Ayar | Açıklama |
| --- | --- |
| `company` | Telefon, e-posta, adres, çalışma saatleri, sosyal medya adresleri |
| `mail_to` / `mail_from` | İletişim formu mesajlarının gideceği ve gönderileceği adres |
| `smtp` | Doldurulursa e-postalar SMTP ile gönderilir (önerilir) |
| `show_inactive` | XML'de pasif (`active=0`) ürünler de gösterilsin mi |
| `show_prices` | Fiyatlar gösterilsin mi (fiyatı 0 olanlarda gösterilmez) |
| `show_buy_link` | Ürün detayında mağaza bağlantısı gösterilsin mi |
| `per_page` | Ürün listesinde sayfa başına ürün sayısı |

## İletişim formu

Gönderilen her mesaj `mail_to` adresine e-posta ile iletilir ve ayrıca
`storage/messages.php` dosyasına (her satır bir mesaj) kaydedilir. Bu dosya tarayıcıdan açılamaz;
dosya yöneticisi ile görüntüleyebilirsiniz.

## Klasör yapısı

```
index.php        Ana sayfa
kurumsal.php     Kurumsal
urunler.php      Ürün listesi (kategori, marka, arama, sıralama)
urun.php         Ürün detayı
iletisim.php     İletişim ve form
404.php          Bulunamayan sayfa
sitemap.php      Site haritası
includes/        Ayarlar, ortak şablon ve ürün işlevleri
assets/          Stil, betik ve logo
storage/         Önbellek, yedek XML ve form mesajları (yazılabilir olmalı)
cron/            Ürün yenileme betiği
tests/           Küçük denetimler: php tests/run.php
```
