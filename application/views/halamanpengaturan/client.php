<!-- Content wrapper -->
<div class="content-wrapper">
    <!-- Content -->

    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4"><span class="text-muted fw-light">Pengaturan Akun /</span> Data Aplikasi Client
        </h4>

        <div class="row">
            <div class="col-md-12">
                <ul class="nav nav-pills flex-column flex-md-row mb-3">
                    <?php
                    if ($userid != '1') {
                        if ($plh != '1') {
                            if ($plt != '1') {
                                ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="<?= site_url('profil'); ?>" data-loader><i
                                            class="bx bx-user me-1"></i>
                                        Data Pegawai</a>
                                </li>
                            <?php }
                        }
                    }

                    if ($plh != '1') {
                        if ($plt != '1') {
                            ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= site_url('user'); ?>" data-loader><i
                                        class="bx bx-user-circle me-1"></i>
                                    Data User</a>
                            </li>
                        <?php }
                    }

                    if (in_array($role, ['super', 'admin_satker', 'validator_kepeg_satker'])) {
                        ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= site_url('plh'); ?>" data-loader><i class="bx bx-bell me-1"></i>
                                Pengaturan Plh</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= site_url('app'); ?>" data-loader><i class="bx bx-wrench me-1"></i>
                                Pengaturan Aplikasi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= site_url('mpp'); ?>" data-loader><i
                                    class="bx bx-building me-1"></i>
                                Pengaturan MPP</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active"><i class="bx bx-list-check me-1"></i>
                                Pengaturan Aplikasi Client</a>
                        </li>
                        <?php
                    }
                    ?>
                </ul>

                <div class="card mb-4">
                    <h5 class="card-header">Data Aplikasi Client SSO MS Banda Aceh</h5>
                    <div class="card-body">
                        <div class="card-title d-flex align-items-right">
                            <button type="button" class="btn btn-primary"
                                onclick="BukaModalClient('<?php echo base64_encode($this->encryption->encrypt(-1)); ?>')"><i
                                    class="bx bx-plus me-1"></i>Tambah
                                Data</button>
                        </div>
                        <table id="tabelClient" class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NAMA APLIKASI</th>
                                    <th>DESKRIPSI APLIKASI</th>
                                    <th>STATUS</th>
                                    <th>AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                foreach ($client as $item) {
                                    ?>
                                    <tr>
                                        <td>
                                            <?= $no ?>
                                        </td>
                                        <td>
                                            <?= $item['nama_app']; ?>
                                        </td>
                                        <td>
                                            <?= $item['deskripsi']; ?>
                                        </td>
                                        <td>
                                            <?php
                                            if ($item['status'] == '1') {
                                                echo '<span class="badge rounded-pill bg-primary">Aktif</span>';
                                            } else {
                                                echo '<span class="badge rounded-pill bg-secondary">Tidak Aktif</span>';
                                            }
                                            ?>
                                        </td>

                                        <td>
                                            <?php $idEncrypt = str_replace('/', '___', $this->encryption->encrypt($item['id'])); ?>
                                            <div class="dropdown">
                                                <button type="button" class="btn p-0 dropdown-toggle hide-arrow"
                                                    data-bs-toggle="dropdown">
                                                    <i class="bx bx-dots-vertical-rounded"></i>
                                                </button>
                                                <div class="dropdown-menu">
                                                    <button class="dropdown-item" data-bs-target="#tambahModal"
                                                        data-bs-toggle="modal"
                                                        onclick="BukaModalClient('<?= base64_encode($this->encryption->encrypt($item['id'])) ?>')"><i
                                                            class="bx bx-edit-alt me-1"></i> Ubah Data Client</button>
                                                    <a class="dropdown-item" id="hapus" href="#" data-bs-toggle="modal"
                                                        data-bs-target="#hapusClient" data-id="<?= $idEncrypt; ?>"><i
                                                            class="bx bx-trash me-1"></i> Hapus Data Client</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                    $no++;
                                } ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>No</th>
                                    <th>NAMA APLIKASI</th>
                                    <th>DESKRIPSI APLIKASI</th>
                                    <th>STATUS</th>
                                    <th>AKSI</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->

        <div class="content-backdrop fade"></div>
    </div>
    <!-- Content wrapper -->

    <!-- Modal Hapus Pejabat Plh -->
    <div class="modal fade" id="hapusClient" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formPengguna" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="backDropModalTitle">HAPUS DATA CLIENT</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="dropdown-divider"></div>
                <div class="modal-body">
                    <blockquote class="blockquote mt-3">
                        <p>Apakah anda yakin akan menghapus data Plh?</p>
                    </blockquote>
                </div>

                <div class="modal-footer">
                    <a id="hapusClient" class="btn btn-danger" role="button"><span
                            class="badge bg-danger">Hapus</span></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah/Edit Aplikasi Client -->
    <div class="modal fade" id="clientModal" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg">
            <form method="POST" id="formClientSSO" action="<?= site_url('simpan_client') ?>" class="modal-content"
                onsubmit="return showLoaderSweetalert2(this)" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="judul_"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="dropdown-divider"></div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="id" class="form-control" />
                    <div class="row g-2">
                        <div class="col mb-3">
                            <label for="nama_app" class="form-label">NAMA APLIKASI</label><code> *</code>
                            <input type="text" name="nama_app" id="nama_app" class="form-control"
                                placeholder="Masukkan Nama Aplikasi" autocomplete="off" />
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col mb-3">
                            <label for="deskripsi" class="form-label">DESKRIPSI APLIKASI</label><code> *</code>
                            <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3"
                                placeholder="Masukkan Deskripsi Aplikasi" autocomplete="off"></textarea>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col mb-3">
                            <label for="domain" class="form-label">NAMA DOMAIN APLIKASI</label><code> *</code>
                            <input type="text" name="domain" id="domain" class="form-control"
                                placeholder="Masukkan Nama Domain Aplikasi" autocomplete="off" />
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col mb-3">
                            <label for="status" class="form-label">STATUS APLIKASI</label><code> *</code>
                            <div id="status_"></div>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 mb-0">
                            <div class="form-group">
                                <label for="foto" class="form-label">IKON APLIKASI</label>
                                <div class="d-flex align-items-start align-items-sm-center gap-4">
                                    <img alt="icon-app" class="d-block rounded" height="120" width="180"
                                        id="uploadedIcon" />
                                    <div class="button-wrapper">
                                        <label for="ikon" class="btn btn-primary me-2 mb-4" tabindex="0">
                                            <span class="d-none d-sm-block">Pilih Ikon</span>
                                            <i class="bx bx-upload d-block d-sm-none"></i>
                                        </label>

                                        <p class="text-muted mb-0">Allowed PNG. Max size of 5 Mb</p>
                                    </div>
                                </div>
                                <input hidden type="file" id="ikon" name="foto" class="account-file-input"
                                    accept="image/png" />
                            </div>
                        </div>
                    </div>

                    <label class="form-label"><code><i>* Wajib Diisi</i></code></label>
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<div class="layout-overlay layout-menu-toggle"></div>
</div>

<script>
        // Fungsi untuk menampilkan preview gambar
        function previewImage(input, imgElementId) {
            const file = input.files[0];
            const preview = document.getElementById(imgElementId);

            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    preview.src = event.target.result; // Set src ke hasil pembacaan
                }
                reader.readAsDataURL(file); // Baca file sebagai URL data
            }
        }

        // Event listener untuk foto pegawai
        document.getElementById('ikon').addEventListener('change', function () {
            previewImage(this, 'uploadedIcon'); // Menampilkan preview pada gambar pegawai
        });
    </script>