<?php
session_start();

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

// Ambil data user yang login
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);

$success = '';
$error = '';

// Update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $kelas = mysqli_real_escape_string($conn, $_POST['kelas']);
    $nomor_kelas = mysqli_real_escape_string($conn, $_POST['nomor_kelas']);
    $jurusan = mysqli_real_escape_string($conn, $_POST['jurusan']);
    $angkatan = mysqli_real_escape_string($conn, $_POST['angkatan']);
    
    if (empty($nama) || empty($email)) {
        $error = 'Nama dan email harus diisi!';
    } else {
        // Cek email duplikat (kecuali email sendiri)
        $check_email = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email' AND id != $user_id");
        if (mysqli_num_rows($check_email) > 0) {
            $error = 'Email sudah digunakan!';
        } else {
            $update_sql = "UPDATE users SET 
                          nama = '$nama',
                          email = '$email',
                          kelas = '$kelas',
                          nomor_kelas = '$nomor_kelas',
                          jurusan = '$jurusan',
                          angkatan = '$angkatan'
                          WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_sql)) {
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;
                $success = 'Profile berhasil diupdate!';
                
                // Refresh data
                $result = mysqli_query($conn, $sql);
                $user = mysqli_fetch_assoc($result);
            } else {
                $error = 'Gagal update profile!';
            }
        }
    }
}

// Update password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field password harus diisi!';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Password baru tidak cocok!';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Verify current password
        if (password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_sql = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_sql)) {
                $success = 'Password berhasil diubah!';
            } else {
                $error = 'Gagal mengubah password!';
            }
        } else {
            $error = 'Password lama salah!';
        }
    }
}

$kelas_lengkap = $user['kelas'] . ' ' . $user['jurusan'] . ' ' . $user['nomor_kelas'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Sistem Informasi Sekolah</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', sans-serif;
            background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
            padding: 16px 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            font-size: 20px;
            font-weight: 700;
        }

        .nav-menu {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-menu a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: opacity 0.3s;
        }

        .nav-menu a:hover {
            opacity: 0.8;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            color: #111827;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .header p {
            color: #6b7280;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 30px;
            margin-bottom: 20px;
            border: 1px solid #f3f4f6;
        }

        .card h2 {
            color: #111827;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #fef2f2;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            padding: 15px;
            background: #fef2f2;
            border-radius: 8px;
            border: 1px solid #fecaca;
        }

        .info-item label {
            display: block;
            color: #6b7280;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-item p {
            color: #111827;
            font-size: 16px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        label {
            display: block;
            color: #374151;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        input, select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }

        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(220, 38, 38, 0.3);
        }

        .btn:active {
            transform: translateY(0);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .alert-success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">📚 Sistem Informasi Sekolah</div>
            <div class="nav-menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>Profile Saya</h1>
            <p>Kelola informasi akun kamu</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Info Card -->
        <div class="card">
            <h2>📋 Informasi Akun</h2>
            <div class="info-grid">
                <div class="info-item">
                    <label>Nama Lengkap</label>
                    <p><?php echo htmlspecialchars($user['nama']); ?></p>
                </div>
                <div class="info-item">
                    <label>Email</label>
                    <p><?php echo htmlspecialchars($user['email']); ?></p>
                </div>
                <div class="info-item">
                    <label>Kelas</label>
                    <p><?php echo htmlspecialchars($kelas_lengkap); ?></p>
                </div>
                <div class="info-item">
                    <label>Angkatan</label>
                    <p><?php echo htmlspecialchars($user['angkatan']); ?></p>
                </div>
            </div>
        </div>

        <!-- Update Profile Form -->
        <div class="card">
            <h2>✏️ Edit Profile</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Kelas</label>
                        <select name="kelas" required>
                            <option value="10" <?php echo $user['kelas'] == '10' ? 'selected' : ''; ?>>10</option>
                            <option value="11" <?php echo $user['kelas'] == '11' ? 'selected' : ''; ?>>11</option>
                            <option value="12" <?php echo $user['kelas'] == '12' ? 'selected' : ''; ?>>12</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nomor Kelas</label>
                        <select name="nomor_kelas" required>
                            <option value="1" <?php echo $user['nomor_kelas'] == '1' ? 'selected' : ''; ?>>1</option>
                            <option value="2" <?php echo $user['nomor_kelas'] == '2' ? 'selected' : ''; ?>>2</option>
                            <option value="3" <?php echo $user['nomor_kelas'] == '3' ? 'selected' : ''; ?>>3</option>
                            <option value="4" <?php echo $user['nomor_kelas'] == '4' ? 'selected' : ''; ?>>4</option>
                            <option value="5" <?php echo $user['nomor_kelas'] == '5' ? 'selected' : ''; ?>>5</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Jurusan</label>
                        <select name="jurusan" required>
                            <option value="TKJ" <?php echo $user['jurusan'] == 'TKJ' ? 'selected' : ''; ?>>TKJ</option>
                            <option value="AKL" <?php echo $user['jurusan'] == 'AKL' ? 'selected' : ''; ?>>AKL</option>
                            <option value="Lakes" <?php echo $user['jurusan'] == 'Lakes' ? 'selected' : ''; ?>>Lakes</option>
                            <option value="Perhotelan" <?php echo $user['jurusan'] == 'Perhotelan' ? 'selected' : ''; ?>>Perhotelan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Angkatan</label>
                        <input type="number" name="angkatan" value="<?php echo htmlspecialchars($user['angkatan']); ?>" min="2000" max="2100" required>
                    </div>
                </div>

                <button type="submit" name="update_profile" class="btn">Simpan Perubahan</button>
            </form>
        </div>

        <!-- Change Password Form -->
        <div class="card">
            <h2>🔒 Ubah Password</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="current_password" placeholder="Masukkan password lama" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="new_password" placeholder="Min. 6 karakter" required>
                    </div>
                    <div class="form-group">
                        <label>Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" placeholder="Ulangi password baru" required>
                    </div>
                </div>

                <button type="submit" name="update_password" class="btn">Ubah Password</button>
            </form>
        </div>
    </div>
</body>
</html>
