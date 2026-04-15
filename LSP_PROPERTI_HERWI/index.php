<?php
// FUNCTION: BACA DATA JSON
function readData() {
    $file = "properti.json"; // nama file penyimpanan data

    // cek apakah file ada atau belum
    if (!file_exists($file)) {
        // jika belum ada → buat file baru dengan isi array kosong
        file_put_contents($file, json_encode([]));
    }

    // mengambil isi file properti.json
    $data = file_get_contents($file);


    // Mengubah (decode) JSON menjadi array PHP
    // decode adalah JSON ke ARRAY 
    // true = hasilnya array (bukan object)
    return json_decode($data, true);
}

// FUNCTION: SIMPAN DATA KE JSON
function saveData($data) {
    // simpan data ke file JSON
    // JSON_PRETTY_PRINT → biar rapi
    // JSON_UNESCAPED_SLASHES → biar simbol "/" tidak berubah jadi "\"
    file_put_contents("properti.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// VALIDASI FORM
$errors = []; // array untuk menampung error

// cek apakah tombol "tambah" ditekan
if (isset($_POST['tambah'])) {

    // ambil data dari input form
    $nama = $_POST["nama"];
    $foto = $_POST["foto"];
    $jenis = $_POST["jenis"];
    $status = $_POST["status"];

    // validasi nama
    if ($nama == "") {
        $errors[] = "Nama properti wajib diisi.";
    }

    // validasi link foto
    if ($foto == "") {
        $errors[] = "Link foto wajib diisi.";
    } elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
        // cek apakah format URL valid
        $errors[] = "Format URL tidak valid.";
    } else {
        // validasi ekstensi file gambar
        $allowedExtensions = ['jpg','jpeg'];

        // ambil ekstensi dari URL
        $ext = strtolower(pathinfo(parse_url($foto, PHP_URL_PATH), PATHINFO_EXTENSION));

        // cek apakah ekstensi sesuai
        if (!in_array($ext, $allowedExtensions)) {
            $errors[] = "URL harus berupa file gambar .jpg/.jpeg.";
        }
    }

    // jika tidak ada error
    if (empty($errors)) {

        // ambil data lama dari JSON
        $data = readData();

        // tambahkan data baru
        $data[] = [
            "id" => time(), // id unik berdasarkan waktu
            "nama" => $nama,
            "foto" => $foto,
            "jenis" => $jenis,
            "status" => $status
        ];

        // simpan kembali ke JSON
        saveData($data);

        // redirect ke halaman utama
        header("Location: index.php");
        exit();
    }
}

// HAPUS DATA
if (isset($_GET["hapus"])) {

    $id = $_GET["hapus"]; // ambil id dari URL

    $data = readData(); // ambil semua data

    // filter data (hapus yang id-nya sama)
    $data = array_filter($data, function($item) use ($id) {
        return $item["id"] != $id;
    });

    // simpan ulang data (array_values untuk reset index)
    saveData(array_values($data));

    // redirect
    header("Location: index.php");
    exit;
}

// ambil data untuk ditampilkan
$data = readData();
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mini Inventory Properti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<div class="container py-5">
    <h1 class="mb-4">Mini Inventory Properti</h1>

    <!-- FORM INPUT -->
    <div class="card mb-4">
        <div class="card-body">

            <!-- tampilkan error -->
            <?php if (!empty($errors)) : ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?= $error ?></li> <!-- tampilkan tiap error -->
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- form input -->
            <form action="" method="post">

                <!-- input nama -->
                <div class="mb-3">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Properti">
                </div>

                <!-- input foto -->
                <div class="mb-3">
                    <input type="text" name="foto" class="form-control" placeholder="Link Foto .JPG">
                    <p class="text-muted">Contoh: https://example.com/gambar.jpg</p>
                </div>

                <!-- select jenis & status -->
                <div class="row">
                    <div class="col">
                        <select name="jenis" class="form-select">
                            <option value="">--Pilih Jenis--</option>
                            <option value="Rumah">Rumah</option>
                            <option value="Ruko">Ruko</option>
                            <option value="Tanah">Tanah</option>
                        </select>
                    </div>

                    <div class="col">
                        <select name="status" class="form-select">
                            <option value="">--Pilih Status--</option>
                            <option value="Tersedia">Tersedia</option>
                            <option value="Terjual">Terjual</option>
                        </select>
                    </div>
                </div>

                <!-- tombol submit -->
                <button type="submit" name="tambah" class="btn btn-primary mt-3">
                    Simpan
                </button>

            </form>
        </div>
    </div>

        <div class="mb-3 text-center position-relative" style="display:inline-block; width:100%;">
            <input type="text" id="searchInput" class="form-control" placeholder="Cari properti...">

            <!-- Badge di pojok kanan bawah input, di luar kotak -->
            <span id="countBadge" 
                class="badge bg-primary position-absolute"
                style="right:0; bottom:-50px;">
                0
            </span>
        </div>

    <div class="text-center mb-4">
        <!-- data-filters dipakai di JavaScript -->
        <button class="btn btn-primary filter-btn" data-filters="Semua">Semua</button>
        <button class="btn btn-primary filter-btn" data-filters="Rumah">Rumah</button>
        <button class="btn btn-primary filter-btn" data-filters="Ruko">Ruko</button>
        <button class="btn btn-primary filter-btn" data-filters="Tanah">Tanah</button>
        <button class="btn btn-primary filter-btn" data-filters="Tersedia">Tersedia</button>
        <button class="btn btn-primary filter-btn" data-filters="Terjual">Terjual</button>
    </div>

    <div class="row">
        <h3>Daftar Properti</h3>

        <?php foreach ($data as $item) : ?>
            <div class="col-md-4 mb-4 card-item"
                data-jenis="<?= $item['jenis'] ?>" 
                data-status="<?= $item['status'] ?>">

                <div class="card h-100 shadow">

                    <!-- gambar -->
                    <img src="<?= $item["foto"] ?>" 
                        style="height:200px; object-fit:cover;" 
                        class="card-img-top">

                    <div class="card-body">
                        <!-- nama -->
                        <h5><?= $item["nama"] ?></h5>

                        <!-- jenis -->
                        <p>Jenis: <?= $item["jenis"] ?></p>

                        <!-- status -->
                        <p>Status: <?= $item["status"] ?></p>

                        <!-- tombol hapus -->
                        <a href="?hapus=<?= $item['id'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Yakin ingin menghapus?')">
                           Hapus
                        </a>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<script>
// ambil input search berdasarkan id
// mendeklarasikan variabel
const searchInput = document.getElementById("searchInput");

// ambil badge jumlah data
const countBadge = document.getElementById("countBadge");
// menyimpan filter yang sedang aktif (default = Semua)
let currentFilter = "Semua";
function filterData() {

    // ambil keyword dari input, ubah ke huruf kecil (biar tidak case-sensitive)
    let keyword = searchInput.value.toLowerCase();

    // variabel untuk menghitung jumlah item yang tampil
    let count = 0; 

    // ambil semua card properti
    document.querySelectorAll(".card-item").forEach((card) => {

        // ambil nama properti dari tag <h5>
        let nama = card.querySelector("h5").innerText.toLowerCase();

        // ambil jenis dari attribute data-jenis
        let jenis = card.dataset.jenis;

        // ambil status dari attribute data-status
        let status = card.dataset.status;

        // kondisi:
        // - jika filter = Semua → semua lolos
        // - jika tidak → harus cocok jenis ATAU status
        let cocokFilter =
            currentFilter === "Semua" ||     // semua ditampilkan
            jenis === currentFilter ||       // cocok jenis
            status === currentFilter;        // cocok status

        // cek apakah nama mengandung keyword
        let cocokSearch = nama.includes(keyword);

        // jika lolos filter DAN search
        if (cocokFilter && cocokSearch) {

            // tampilkan card
            card.style.display = "block";

            // tambah jumlah count
            count++;

        } else {
            // sembunyikan card
            card.style.display = "none";
        }

    });

    // tampilkan jumlah item yang lolos filter + search
    countBadge.innerText = count;
}

// ambil semua tombol filter
document.querySelectorAll(".filter-btn").forEach((button) => {

    // tambahkan event ketika tombol diklik
    button.addEventListener("click", function () {

        // ambil nilai filter dari data-filters
        currentFilter = this.dataset.filters;

        // jalankan ulang filter + search
        filterData();
    });

});

// saat user mengetik di input
searchInput.addEventListener("keyup", function () {

    // jalankan ulang filter + search
    filterData();
});

// supaya langsung tampil count awal
filterData();
</script>
</body>
</html>
