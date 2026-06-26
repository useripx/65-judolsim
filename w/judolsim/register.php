<?php
session_start();
require_once 'config.php';
require_once 'includes/Auth.php';

$auth = new Auth();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
$form_data = [
    'nama' => '',
    'no_hp' => '',
    'user_id' => ''
];

// Process registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']);
    
    // Store form data for re-fill
    $form_data = [
        'nama' => $nama,
        'no_hp' => $no_hp
    ];
    
    // Validation
    $errors = [];
    
    if (empty($nama)) {
        $errors[] = 'Nama tidak boleh kosong';
    }
    
    if (empty($no_hp)) {
        $errors[] = 'Nomor HP tidak boleh kosong';
    } elseif (!preg_match('/^08[0-9]{9,12}$/', $no_hp)) {
        $errors[] = 'Format nomor HP tidak valid (contoh: 081234567890)';
    }
    
    if (empty($password)) {
        $errors[] = 'Password tidak boleh kosong';
    } elseif (strlen($password) < 4) {
        $errors[] = 'Password minimal 4 karakter';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Password tidak cocok';
    }
    
    if (!$agree_terms) {
        $errors[] = 'Anda harus menyetujui syarat dan ketentuan';
    }
    
    if (empty($errors)) {
        // Check if phone number already exists
        $db = Database::getInstance();
        $existing_user = $db->fetchOne("SELECT id FROM users WHERE no_hp = ?", [$no_hp]);
        
        if ($existing_user) {
            $errors[] = 'Nomor HP sudah terdaftar';
        } else {
            // Register user
            require_once 'includes/User.php';
            $user_id = User::register($nama, $no_hp, $password);
            
            if ($user_id) {
                // Auto login after registration
                if ($auth->login($user_id, $password)) {
                    header('Location: dashboard.php?welcome=1');
                    exit;
                } else {
                    $message = '<div class="alert alert-success">Registrasi berhasil! Silakan login.</div>';
                    header('Location: login.php?registered=1');
                    exit;
                }
            } else {
                $errors[] = 'Registrasi gagal. Silakan coba lagi.';
            }
        }
    }
    
    if (!empty($errors)) {
        $message = '<div class="alert alert-danger"><ul class="mb-0">';
        foreach ($errors as $error) {
            $message .= '<li>' . $error . '</li>';
        }
        $message .= '</ul></div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .register-container {
            max-width: 500px;
            margin: 0 auto;
        }
        .register-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
            overflow: hidden;
        }
        .register-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            padding: 30px;
            text-align: center;
        }
        .register-header i {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .register-body {
            padding: 30px;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 15px;
            border-radius: 10px;
        }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #28a745;
            box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.25);
            color: white;
        }
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        .input-group-text {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
        }
        .btn-register {
            background: linear-gradient(135deg, #e94560, #ff6b8b);
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            border-radius: 10px;
            transition: transform 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
        }
        .register-links {
            margin-top: 20px;
            text-align: center;
        }
        .register-links a {
            color: #e94560;
            text-decoration: none;
            transition: color 0.3s;
        }
        .register-links a:hover {
            color: #ff6b8b;
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .strength-0 { width: 0%; background: #dc3545; }
        .strength-1 { width: 25%; background: #dc3545; }
        .strength-2 { width: 50%; background: #ffc107; }
        .strength-3 { width: 75%; background: #28a745; }
        .strength-4 { width: 100%; background: #28a745; }
        .benefit-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        .benefit-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.2rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="register-card">
                <div class="register-header">
                    <i class="fas fa-user-plus"></i>
                    <h1 class="text-white">Daftar Akun Baru</h1>
                    <p class="text-white mb-0">Bergabung dan dapatkan bonus!</p>
                </div>
                
                <div class="register-body">
                    <?php echo $message; ?>
                    
                    <form method="POST" action="register.php" id="registerForm">
                        <!-- Nama -->
                        <div class="mb-3">
                            <label for="nama" class="form-label text-white">Nama Lengkap *</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-user"></i>
                                </span>
                                <input type="text" 
                                       class="form-control" 
                                       id="nama" 
                                       name="nama" 
                                       value="<?php echo htmlspecialchars($form_data['nama']); ?>"
                                       placeholder="Masukkan nama lengkap" 
                                       required
                                       autofocus>
                            </div>
                        </div>

                        <!-- No HP -->
                        <div class="mb-3">
                            <label for="no_hp" class="form-label text-white">Nomor HP *</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-phone"></i>
                                </span>
                                <input type="tel" 
                                       class="form-control" 
                                       id="no_hp" 
                                       name="no_hp" 
                                       value="<?php echo htmlspecialchars($form_data['no_hp']); ?>"
                                       placeholder="08xxxxxxxxxx" 
                                       pattern="^08[0-9]{9,12}$"
                                       required>
                            </div>
                            <small class="text-muted">Contoh: 081234567890</small>
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <label for="password" class="form-label text-white">Password *</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       name="password" 
                                       placeholder="Minimal 4 karakter" 
                                       required
                                       oninput="checkPasswordStrength(this.value)">
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength mt-2" id="passwordStrength"></div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label text-white">Konfirmasi Password *</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" 
                                       class="form-control" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       placeholder="Ketik ulang password" 
                                       required
                                       oninput="checkPasswordMatch()">
                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div id="passwordMatch" class="mt-2"></div>
                        </div>

                        <!-- Terms -->
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="agree_terms" name="agree_terms" required>
                                <label class="form-check-label text-white" for="agree_terms">
                                    Saya setuju dengan <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">syarat dan ketentuan</a>
                                </label>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-register btn-lg" id="submitBtn">
                                <i class="fas fa-user-plus"></i> DAFTAR SEKARANG
                            </button>
                        </div>
                    </form>

                    <!-- Links -->
                    <div class="register-links mt-4">
                        <p class="text-white">
                            Sudah punya akun? 
                            <a href="login.php" class="fw-bold">Login Sekarang!</a>
                        </p>
                        <p class="text-white mb-0">
                            Kembali ke 
                            <a href="<?php echo SITE_URL; ?>" class="fw-bold">Beranda</a>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Registration Benefits -->
            <div class="card mt-4 bg-dark text-white">
                <div class="card-body">
                    <h5 class="text-center mb-3"><i class="fas fa-gift"></i> Keuntungan Bergabung</h5>
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div>
                            <strong>Bonus Registrasi</strong>
                            <p class="mb-0">Dapatkan <?php echo number_format(REGISTRATION_BONUS, 0, ',', '.'); ?> chips gratis!</p>
                        </div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div>
                            <strong>Bonus Deposit Pertama</strong>
                            <p class="mb-0">Deposit pertama dapat bonus <?php echo number_format(WELCOME_BONUS, 0, ',', '.'); ?> chips!</p>
                        </div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <strong>Akun Aman</strong>
                            <p class="mb-0">Keamanan data terjamin dengan enkripsi</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Warning -->
            <div class="alert alert-warning mt-4" role="alert">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Penting:</strong> Game ini hanya untuk hiburan. Mainlah dengan bertanggung jawab.
            </div>
        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Syarat dan Ketentuan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Ketentuan Umum</h6>
                    <p>Dengan mendaftar di <?php echo SITE_NAME; ?>, Anda setuju untuk:</p>
                    <ul>
                        <li>Berusia minimal 18 tahun</li>
                        <li>Menyediakan data yang akurat dan valid</li>
                        <li>Bertanggung jawab atas keamanan akun</li>
                        <li>Tidak menggunakan akun untuk kegiatan ilegal</li>
                    </ul>
                    
                    <h6>2. Bonus dan Promosi</h6>
                    <ul>
                        <li>Bonus registrasi: <?php echo number_format(REGISTRATION_BONUS, 0, ',', '.'); ?> chips</li>
                        <li>Bonus deposit pertama: <?php echo number_format(WELCOME_BONUS, 0, ',', '.'); ?> chips</li>
                        <li>Bonus tidak dapat ditarik sebagai uang tunai</li>
                        <li>Administrator berhak membatalkan bonus jika terdeteksi penyalahgunaan</li>
                    </ul>
                    
                    <h6>3. Deposit dan Withdraw</h6>
                    <ul>
                        <li>Minimum deposit: Rp <?php echo number_format(MIN_DEPOSIT, 0, ',', '.'); ?></li>
                        <li>Maksimum deposit: Rp <?php echo number_format(MAX_DEPOSIT, 0, ',', '.'); ?></li>
                        <li>Deposit diproses dalam 1x24 jam</li>
                        <li>Semua transaksi bersifat final</li>
                    </ul>
                    
                    <h6>4. Tanggung Jawab</h6>
                    <ul>
                        <li>Game ini hanya untuk hiburan semata</li>
                        <li>Mainlah dengan bertanggung jawab</li>
                        <li>Jika mengalami masalah kecanduan, segera hubungi kami</li>
                        <li>Kami tidak bertanggung jawab atas kerugian finansial</li>
                    </ul>
                    
                    <h6>5. Privasi</h6>
                    <ul>
                        <li>Data pribadi Anda akan dijaga kerahasiaannya</li>
                        <li>Kami tidak akan membagikan data ke pihak ketiga tanpa izin</li>
                        <li>Data digunakan hanya untuk keperluan layanan</li>
                    </ul>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i>
                        Dengan mendaftar, Anda menyetujui semua syarat dan ketentuan di atas.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            togglePasswordVisibility(passwordInput, icon);
        });
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmInput = document.getElementById('confirm_password');
            const icon = this.querySelector('i');
            togglePasswordVisibility(confirmInput, icon);
        });
        
        function togglePasswordVisibility(input, icon) {
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            const strengthBar = document.getElementById('passwordStrength');
            
            if (password.length >= 4) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'password-strength strength-' + Math.min(strength, 4);
            checkPasswordMatch();
        }
        
        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');
            
            if (password && confirmPassword) {
                if (password === confirmPassword) {
                    matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check"></i> Password cocok</span>';
                    submitBtn.disabled = false;
                } else {
                    matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times"></i> Password tidak cocok</span>';
                    submitBtn.disabled = true;
                }
            } else {
                matchDiv.innerHTML = '';
                submitBtn.disabled = true;
            }
        }
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const nama = document.getElementById('nama').value;
            const no_hp = document.getElementById('no_hp').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const agreeTerms = document.getElementById('agree_terms').checked;
            
            // Basic validation
            if (!nama || !no_hp || !password || !confirmPassword) {
                e.preventDefault();
                alert('Semua field harus diisi!');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password tidak cocok!');
                return;
            }
            
            if (password.length < 4) {
                e.preventDefault();
                alert('Password minimal 4 karakter!');
                return;
            }
            
            if (!agreeTerms) {
                e.preventDefault();
                alert('Anda harus menyetujui syarat dan ketentuan!');
                return;
            }
            
            // Phone validation
            const phoneRegex = /^08[0-9]{9,12}$/;
            if (!phoneRegex.test(no_hp)) {
                e.preventDefault();
                alert('Format nomor HP tidak valid! Contoh: 081234567890');
                return;
            }
            
            // Show loading
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> MENDaftarkan...';
        });
        
        // Auto-format phone number
        document.getElementById('no_hp').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (!value.startsWith('08')) {
                value = '08' + value.substring(2);
            }
            if (value.length > 12) {
                value = value.substring(0, 12);
            }
            e.target.value = value;
        });
        
        // Auto-focus on nama field
        document.getElementById('nama').focus();
    </script>
</body>
</html>