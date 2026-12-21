<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Pegawai</title>
    <link rel="icon" href="<?= site_url('assets/img/ms-bna.png') ?>">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            margin: 0;
            padding: 20px;
            background-image: url("<?= site_url('assets/dokumen/foto/bg-account.webp') ?>");
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            flex-direction: column;
        }

        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            padding: 30px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }

        .profile-card img {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #007bff;
            margin-bottom: 20px;
        }

        .profile-name {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }

        .profile-nip,
        .profile-jabatan {
            font-size: 16px;
            margin-top: 6px;
            color: #555;
        }

        .badge {
            display: inline-block;
            background: #007bff;
            color: white;
            font-size: 12px;
            padding: 4px 10px;
            border-radius: 20px;
            margin-top: 12px;
        }

        /* Button Baru */
        .btn-container {
            display: flex;
            gap: 12px;
            max-width: 600px;
            width: 100%;
            margin-top: 16px;
        }

        .btn {
            flex: 1;
            display: block;
            text-align: center;
            text-decoration: none;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-primary {
            background: #007bff;
            color: white;
            box-shadow: 0 4px 12px rgba(0, 123, 255, 0.25);
        }

        .btn-primary:hover {
            background: #0069d9;
        }

        .btn-outline {
            background: white;
            color: #333;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border: 1px solid #e0e0e0;
        }

        .btn-outline:hover {
            background: #f8f9fa;
        }
    </style>
</head>

<body>
    <div class="profile-card">
        <?php if ($foto) {
            ?>
            <img src="<?= base_url($foto) ?>" alt="Foto Pegawai" />
            <?php
        } else {
            ?>
            <img src="<?= site_url('assets/sneat/img/avatars/1.png') ?>" alt="Foto Pegawai" />
        <?php } ?>
        <div class="profile-name"><?= $nama ?></div>
        <div class="profile-nip">NIP: <?= $nip ?></div>
        <div class="profile-jabatan"><?= $jabatan ?></div>
        <div class="badge">Profil Pegawai</div>
    </div>

    <div class="btn-container">
        <a href="https://simari.mahkamahagung.go.id/cek_tte" target="_blank" rel="noopener" class="btn btn-primary">Cek TTE SIMARI</a>
        <a href="https://tte.komdigi.go.id/verifyPDF" target="_blank" rel="noopener" class="btn btn-outline">Verifikasi PDF Komdigi</a>
    </div>
</body>

</html>