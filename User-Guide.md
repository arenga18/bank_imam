# Panduan Penggunaan EcoBuana

+ [About](#about)
+ [CMS Admin](#admin)
+ [Aplikasi User](#user)

## Panduan Penggunaan <a name = "about"></a>
Setelah berhasil menginstall EcoBuana, aplikasi ini membutuhkan input data lebih lanjut oleh admin agar aplikasi ini bisa berjalan dengan baik. Admin dapat mengelola data bank sampah menggunakan CMS yang telah disediakan dengan mengakses link `http://localhost:8000/admin` dengan kredensial sebagai berikut:

    username: admin@crudbooster.com
    password: 123456

## CMS Admin <a name = "admin"></a>
Data yang bisa dikelola oleh Admin pada CMS adalah:

 1. **Data Kategori Sampah.** <br> Data ini perlu ditambahkan untuk mengkategorikan sampah sesuai dengan jenisnya (misal: Anorganik, Plastik, Kertas, Logam, dll).
 2. **Data Sampah.** <br> Admin bisa menambahkan data item sampah setelah membuat kategori sampah, mencakup nama sampah, harga per kg, dan poin yang didapatkan.
 3. **Data Reward.** <br> Reward adalah hadiah yang bisa ditukarkan oleh nasabah bank sampah. Reward dibeli menggunakan poin yang dikumpulkan oleh nasabah setiap kali melakukan transaksi pengumpulan sampah ke bank sampah. 
 4. **Data Nasabah.** <br> Data ini adalah data nasabah yang sudah mendaftar ke website EcoBuana. Admin dapat menambah, mengubah, dan menghapus data nasabah.
 5. **Data Transaksi.** <br> Data ini adalah kumpulan data dari transaksi penukaran sampah ke bank sampah oleh Nasabah. Pada praktiknya, Nasabah akan datang ke bank sampah secara langsung lalu Admin akan mencatat jenis sampah, berat, total pendapatan, dan poin yang akan didapat oleh nasabah dari penukaran sampah yang dilakukan.
 6. **Data Poin.** <br> Admin dapat mengelola data poin yang telah dikumpulkan oleh nasabah pada tiap transaksi. 
 7. **Data Tukar Poin.** <br> Data dari penukaran poin yang dilakukan oleh Nasabah. Admin dapat mengubah status penukaran poin yang terdiri dari:
       - **Pending**: Nasabah baru mengajukan penukaran poin sesuai dengan reward yang diinginkan
       - **On Proses**: Admin akan memeriksa stok reward dan memberi tahu nasabah jika reward tersebut sudah bisa diambil
       - **Diterima**: Admin akan mengubah status menjadi "Diterima" apabila reward tersebut telah diterima oleh User

## Aplikasi Nasabah <a name = "user"></a>
Fitur utama dari aplikasi Nasabah yang bergantung pada CMS Admin adalah:
- **Lihat Sampah**: Daftar jenis sampah yang diterima beserta harga per kilogramnya.
- **Lihat Reward**: Katalog hadiah/voucher yang dapat ditukarkan dengan poin terkumpul.
- **Lihat Riwayat Transaksi**: Rekam jejak penyetoran sampah dan penukaran saldo/poin.
- **Tukar Poin dengan Reward**: Pengajuan penukaran poin nasabah dengan reward yang tersedia.

Nasabah akan bisa menggunakan fitur-fitur di atas apabila Admin sudah menginput data penting pada bagian sebelumnya.
