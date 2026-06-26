from flask import Flask, render_template, request, redirect, url_for, session, jsonify, flash, send_from_directory
import random
import time
import json
import os
from datetime import datetime
from typing import Dict, List, Tuple, Optional, Any
from enum import Enum
import hashlib
from functools import wraps

app = Flask(__name__)
app.secret_key = 'casino_simulator_secret_key_2024'
app.config['SESSION_TYPE'] = 'filesystem'
app.config['PERMANENT_SESSION_LIFETIME'] = 3600  # 1 jam

# ============================================
# ENUM & KONSTANTA
# ============================================

class PaymentMethod(Enum):
    GOPAY = "GoPay"
    OVO = "OVO"
    DANA = "DANA"
    BCA = "Bank BCA"
    BRI = "Bank BRI"
    MANDIRI = "Bank Mandiri"
    PULSA = "Pulsa"
    SHOPEEPAY = "ShopeePay"

class ChipPackage(Enum):
    BRONZE = {"id": "bronze", "nama": "Paket Bronze", "harga": 10000, "chip": 10000, "bonus": 0}
    SILVER = {"id": "silver", "nama": "Paket Silver", "harga": 50000, "chip": 55000, "bonus": 5000}
    GOLD = {"id": "gold", "nama": "Paket Gold", "harga": 100000, "chip": 120000, "bonus": 20000}
    PLATINUM = {"id": "platinum", "nama": "Paket Platinum", "harga": 500000, "chip": 650000, "bonus": 150000}
    DIAMOND = {"id": "diamond", "nama": "Paket Diamond", "harga": 1000000, "chip": 1500000, "bonus": 500000}

# ============================================
# MODUL USER
# ============================================

class User:
    def __init__(self, user_id: str = "", nama: str = "", no_hp: str = "", password: str = ""):
        self.id = user_id
        self.nama = nama
        self.no_hp = no_hp
        self.password_hash = self._hash_password(password) if password else ""
        self.saldo_cash = 0
        self.saldo_chip = 0
        self.total_deposit = 0
        self.total_withdraw = 0
        self.total_kalah = 0
        self.total_menang = 0
        self.jumlah_spin = 0
        self.rating_kecanduan = 0
        self.tanggal_daftar = datetime.now()
        self.last_login = datetime.now()
        self.is_vip = False
        self.deposit_history = []
        self.purchase_history = []
        self.game_history = []
        
    def _hash_password(self, password: str) -> str:
        return hashlib.sha256(password.encode()).hexdigest()
    
    def check_password(self, password: str) -> bool:
        return self.password_hash == self._hash_password(password)
    
    def update_login(self):
        self.last_login = datetime.now()
    
    def to_dict(self) -> Dict[str, Any]:
        return {
            'id': self.id,
            'nama': self.nama,
            'no_hp': self.no_hp,
            'password_hash': self.password_hash,
            'saldo_cash': self.saldo_cash,
            'saldo_chip': self.saldo_chip,
            'total_deposit': self.total_deposit,
            'total_withdraw': self.total_withdraw,
            'total_kalah': self.total_kalah,
            'total_menang': self.total_menang,
            'jumlah_spin': self.jumlah_spin,
            'rating_kecanduan': self.rating_kecanduan,
            'tanggal_daftar': self.tanggal_daftar.isoformat(),
            'last_login': self.last_login.isoformat(),
            'is_vip': self.is_vip,
            'deposit_history': self.deposit_history,
            'purchase_history': self.purchase_history,
            'game_history': self.game_history
        }
    
    @classmethod
    def from_dict(cls, data: Dict[str, Any]) -> 'User':
        user = cls()
        user.id = data.get('id', '')
        user.nama = data.get('nama', '')
        user.no_hp = data.get('no_hp', '')
        user.password_hash = data.get('password_hash', '')
        user.saldo_cash = data.get('saldo_cash', 0)
        user.saldo_chip = data.get('saldo_chip', 0)
        user.total_deposit = data.get('total_deposit', 0)
        user.total_withdraw = data.get('total_withdraw', 0)
        user.total_kalah = data.get('total_kalah', 0)
        user.total_menang = data.get('total_menang', 0)
        user.jumlah_spin = data.get('jumlah_spin', 0)
        user.rating_kecanduan = data.get('rating_kecanduan', 0)
        user.is_vip = data.get('is_vip', False)
        user.deposit_history = data.get('deposit_history', [])
        user.purchase_history = data.get('purchase_history', [])
        user.game_history = data.get('game_history', [])
        
        try:
            user.tanggal_daftar = datetime.fromisoformat(data.get('tanggal_daftar', ''))
        except:
            user.tanggal_daftar = datetime.now()
            
        try:
            user.last_login = datetime.fromisoformat(data.get('last_login', ''))
        except:
            user.last_login = datetime.now()
        
        return user

# ============================================
# USER MANAGER - DIPERBAIKI
# ============================================

class UserManager:
    def __init__(self, filename: str = "data/akun.txt"):
        self.filename = filename
        self.users: Dict[str, User] = {}
        self._ensure_data_dir()
        self._load_users()
    
    def _ensure_data_dir(self):
        if not os.path.exists('data'):
            os.makedirs('data')
    
    def _load_users(self):
        if not os.path.exists(self.filename):
            print(f"📁 File {self.filename} tidak ditemukan. Membuat baru...")
            self.users = {}
            self._save_users()
            return
        
        try:
            if os.path.getsize(self.filename) == 0:
                print(f"⚠️  File {self.filename} kosong. Membuat baru...")
                self.users = {}
                self._save_users()
                return
            
            with open(self.filename, 'r', encoding='utf-8') as f:
                content = f.read().strip()
                
                if not content:
                    print(f"⚠️  File {self.filename} kosong. Membuat baru...")
                    self.users = {}
                    self._save_users()
                    return
                    
                data = json.loads(content)
                
            for user_id, user_data in data.items():
                try:
                    user = User.from_dict(user_data)
                    self.users[user_id] = user
                except Exception as e:
                    print(f"⚠️  Error loading user {user_id}: {e}")
                    user = User()
                    user.id = user_id
                    user.nama = user_data.get('nama', f'User_{user_id}')
                    self.users[user_id] = user
            
            print(f"✅ Loaded {len(self.users)} users from {self.filename}")
            
        except json.JSONDecodeError as e:
            print(f"⚠️  File {self.filename} corrupted: {e}")
            backup_file = f"{self.filename}.corrupted.{datetime.now().strftime('%Y%m%d_%H%M%S')}"
            try:
                import shutil
                shutil.copy2(self.filename, backup_file)
                print(f"⚠️  Backup corrupted file: {backup_file}")
            except:
                pass
                
            self.users = {}
            self._save_users()
            
        except Exception as e:
            print(f"⚠️  Error loading {self.filename}: {e}")
            self.users = {}
            self._save_users()
    
    def _save_users(self):
        try:
            data = {}
            for user_id, user in self.users.items():
                data[user_id] = user.to_dict()
            
            with open(self.filename, 'w', encoding='utf-8') as f:
                json.dump(data, f, indent=2, ensure_ascii=False)
            
            print(f"💾 Data tersimpan ke {self.filename}")
            return True
            
        except Exception as e:
            print(f"❌ Error saving to {self.filename}: {e}")
            return False
    
    def auto_save(self):
        return self._save_users()
    
    def register_user(self, nama: str, no_hp: str, password: str) -> Optional[User]:
        user_id = f"USER{random.randint(10000, 99999)}"
        while user_id in self.users:
            user_id = f"USER{random.randint(10000, 99999)}"
        
        user = User(user_id, nama, no_hp, password)
        user.saldo_chip = 1000  # Bonus registrasi
        
        self.users[user_id] = user
        self.auto_save()
        
        return user
    
    def login(self, user_id: str = "", no_hp: str = "", password: str = "") -> Optional[User]:
        user = None
        
        if user_id and user_id in self.users:
            user = self.users[user_id]
        elif no_hp:
            for u in self.users.values():
                if u.no_hp == no_hp:
                    user = u
                    break
        
        if user and user.check_password(password):
            user.update_login()
            self.auto_save()
            return user
        
        return None
    
    def get_user(self, user_id: str) -> Optional[User]:
        return self.users.get(user_id)

# ============================================
# GAME MANAGER - VERSI DIPERBAIKI
# ============================================

class GameManager:
    def __init__(self, user_manager: UserManager):
        self.user_manager = user_manager
        self.chip_packages = list(ChipPackage)
    
    def get_packages(self):
        return self.chip_packages
    
    def buy_chips(self, user_id: str, package_id: str) -> Tuple[bool, str, dict]:
        """BELI CHIP - FIXED VERSION"""
        user = self.user_manager.get_user(user_id)
        if not user:
            return False, "User tidak ditemukan", {}
        
        # DEBUG LOG
        print(f"\n{'='*50}")
        print(f"[BUY_CHIPS DEBUG] User ID: {user_id}")
        print(f"[BUY_CHIPS DEBUG] Package ID: {package_id}")
        print(f"[BUY_CHIPS DEBUG] User saldo cash: Rp {user.saldo_cash:,}")
        
        # Cari paket
        package = None
        for pkg in self.chip_packages:
            if pkg.value['id'] == package_id:
                package = pkg
                break
        
        if not package:
            return False, "Paket tidak ditemukan", {}
        
        pkg_data = package.value
        
        print(f"[BUY_CHIPS DEBUG] Paket ditemukan: {pkg_data['nama']}")
        print(f"[BUY_CHIPS DEBUG] Harga paket: Rp {pkg_data['harga']:,}")
        print(f"[BUY_CHIPS DEBUG] Cek: {user.saldo_cash} >= {pkg_data['harga']} = {user.saldo_cash >= pkg_data['harga']}")
        
        # FIXED: Cek saldo dengan benar
        if user.saldo_cash < pkg_data['harga']:
            kekurangan = pkg_data['harga'] - user.saldo_cash
            error_msg = f"❌ Saldo tidak cukup!\nButuh: Rp {pkg_data['harga']:,}\nSaldo Anda: Rp {user.saldo_cash:,}\nKurang: Rp {kekurangan:,}"
            print(f"[BUY_CHIPS DEBUG] {error_msg}")
            return False, error_msg, {}
        
        try:
            print(f"[BUY_CHIPS DEBUG] Proses pembelian dimulai...")
            
            # 1. Kurangi saldo cash
            user.saldo_cash -= pkg_data['harga']
            print(f"[BUY_CHIPS DEBUG] Saldo cash setelah potong: Rp {user.saldo_cash:,}")
            
            # 2. Hitung chip yang didapat
            chips_didapat = pkg_data['chip'] + pkg_data['bonus']
            print(f"[BUY_CHIPS DEBUG] Chip didapat: {chips_didapat:,} (base: {pkg_data['chip']:,} + bonus: {pkg_data['bonus']:,})")
            
            # 3. Tambah chip ke user
            chip_sebelum = user.saldo_chip
            user.saldo_chip += chips_didapat
            print(f"[BUY_CHIPS DEBUG] Chip sebelum: {chip_sebelum:,}, setelah: {user.saldo_chip:,}")
            
            # 4. Bonus kejutan untuk pembelian besar
            bonus_tambahan = 0
            if pkg_data['harga'] >= 500000:
                bonus_tambahan = random.randint(10000, 50000)
                user.saldo_chip += bonus_tambahan
                chips_didapat += bonus_tambahan
                print(f"[BUY_CHIPS DEBUG] Bonus kejutan: {bonus_tambahan:,} chips")
            
            # 5. Catat history
            purchase_record = {
                "package": pkg_data['nama'],
                "amount": pkg_data['harga'],
                "chips": chips_didapat,
                "time": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                "bonus": pkg_data['bonus'] + bonus_tambahan
            }
            user.purchase_history.append(purchase_record)
            print(f"[BUY_CHIPS DEBUG] History tercatat: {purchase_record}")
            
            # 6. Update rating kecanduan
            rating_tambah = (pkg_data['harga'] / 10000)
            user.rating_kecanduan = min(100, user.rating_kecanduan + rating_tambah)
            print(f"[BUY_CHIPS DEBUG] Rating kecanduan: {user.rating_kecanduan:.1f} (+{rating_tambah:.1f})")
            
            # 7. Simpan perubahan
            saved = self.user_manager.auto_save()
            print(f"[BUY_CHIPS DEBUG] Data disimpan: {saved}")
            
            # 8. Siapkan hasil
            result = {
                'success': True,
                'user_id': user_id,
                'package': pkg_data['nama'],
                'amount': pkg_data['harga'],
                'chips_gained': chips_didapat,
                'new_cash': user.saldo_cash,
                'new_chips': user.saldo_chip,
                'bonus': bonus_tambahan,
                'purchase_time': purchase_record['time']
            }
            
            success_msg = f"✅ Berhasil membeli {pkg_data['nama']}!\n🎴 +{chips_didapat:,} chips\n💵 Saldo cash: Rp {user.saldo_cash:,}"
            if bonus_tambahan > 0:
                success_msg += f"\n🎁 Bonus kejutan: +{bonus_tambahan:,} chips!"
            
            print(f"[BUY_CHIPS DEBUG] Pembelian BERHASIL!")
            return True, success_msg, result
            
        except Exception as e:
            error_msg = f"❌ Error saat proses pembelian: {str(e)}"
            print(f"[BUY_CHIPS DEBUG] ERROR: {error_msg}")
            import traceback
            traceback.print_exc()
            return False, error_msg, {}
    
    def play_slot(self, user_id: str, bet_amount: int) -> Tuple[bool, str, dict]:
        user = self.user_manager.get_user(user_id)
        if not user:
            return False, "User tidak ditemukan", {}
        
        if user.saldo_chip < bet_amount:
            return False, f"Chip tidak cukup! Chip Anda: {user.saldo_chip:,}", {}
        
        if bet_amount < 100 or bet_amount > 100000000000:
            return False, "Taruhan harus antara 100-100000000000 chips", {}
        
        # Generate slot result
        symbols = ['🍒', '⭐', '🔔', '7️⃣', '💎']
        result = [random.choice(symbols) for _ in range(3)]
        
        # Hitung kemenangan
        win_amount = 0
        win_type = "KALAH"
        
        if result[0] == result[1] == result[2]:
            win_amount = bet_amount * 10
            win_type = "JACKPOT"
        elif result[0] == result[1] or result[1] == result[2]:
            win_amount = bet_amount * 3
            win_type = "MENANG"
        
        # Update user
        if win_amount > 0:
            user.saldo_chip += win_amount
            user.total_menang += win_amount
        else:
            user.saldo_chip -= bet_amount
            user.total_kalah += bet_amount
        
        user.jumlah_spin += 1
        user.rating_kecanduan = min(100, user.rating_kecanduan + 0.5)
        
        # Catat game history
        user.game_history.append({
            'game': 'slot',
            'bet': bet_amount,
            'win': win_amount,
            'result': result,
            'type': win_type,
            'time': datetime.now().strftime("%Y-%m-%d %H:%M:%S")
        })
        
        self.user_manager.auto_save()
        
        result_data = {
            'success': True,
            'result': result,
            'win_type': win_type,
            'bet_amount': bet_amount,
            'win_amount': win_amount,
            'new_chips': user.saldo_chip,
            'total_spins': user.jumlah_spin
        }
        
        return True, f"Slot Result: {' '.join(result)} - {win_type}!", result_data

# ============================================
# INISIALISASI
# ============================================

user_manager = UserManager()
game_manager = GameManager(user_manager)

# ============================================
# DECORATORS & HELPER FUNCTIONS
# ============================================

def login_required(f):
    @wraps(f)
    def decorated_function(*args, **kwargs):
        if 'user_id' not in session:
            return redirect(url_for('login'))
        return f(*args, **kwargs)
    return decorated_function

def format_rupiah(amount):
    return f"Rp {amount:,}"

def format_chips(amount):
    return f"{amount:,} chips"

# ============================================
# TEMPLATE FILTERS
# ============================================

@app.template_filter('format_number')
def format_number_filter(value):
    try:
        return f"{int(value):,}"
    except:
        return value

@app.template_filter('reverse')
def reverse_filter(seq):
    try:
        return list(reversed(seq))
    except:
        return seq

# ============================================
# CONTEXT PROCESSOR
# ============================================

@app.context_processor
def utility_processor():
    return {
        'format_rupiah': format_rupiah,
        'format_chips': format_chips,
        'format_number': format_number_filter,
        'reverse': reverse_filter
    }

# ============================================
# ROUTES - DIPERBAIKI
# ============================================

@app.route('/')
def index():
    if 'user_id' in session:
        return redirect(url_for('dashboard'))
    return render_template('index.html')

@app.route('/favicon.ico')
def favicon():
    return send_from_directory('static', 'favicon.ico', mimetype='image/vnd.microsoft.icon')

@app.route('/login', methods=['GET', 'POST'])
def login():
    if request.method == 'POST':
        user_id = request.form.get('user_id', '').strip()
        password = request.form.get('password', '').strip()
        
        user = user_manager.login(user_id=user_id, password=password)
        
        if user:
            session['user_id'] = user.id
            session['user_name'] = user.nama
            flash('Login berhasil!', 'success')
            return redirect(url_for('dashboard'))
        else:
            flash('User ID atau password salah!', 'error')
    
    return render_template('login.html')

@app.route('/register', methods=['GET', 'POST'])
def register():
    if request.method == 'POST':
        nama = request.form.get('nama', '').strip()
        no_hp = request.form.get('no_hp', '').strip()
        password = request.form.get('password', '').strip()
        confirm_password = request.form.get('confirm_password', '').strip()
        
        if len(password) < 4:
            flash('Password minimal 4 karakter!', 'error')
        elif password != confirm_password:
            flash('Password tidak cocok!', 'error')
        else:
            user = user_manager.register_user(nama, no_hp, password)
            if user:
                session['user_id'] = user.id
                session['user_name'] = user.nama
                flash('Registrasi berhasil! Anda mendapatkan 1,000 chips bonus!', 'success')
                return redirect(url_for('dashboard'))
            else:
                flash('Registrasi gagal!', 'error')
    
    return render_template('register.html')

@app.route('/dashboard')
@login_required
def dashboard():
    user = user_manager.get_user(session['user_id'])
    if not user:
        session.clear()
        return redirect(url_for('login'))
    
    total_games = user.total_menang + user.total_kalah
    win_rate = (user.total_menang / total_games * 100) if total_games > 0 else 0
    
    return render_template('dashboard.html', 
                         user=user,
                         win_rate=f"{win_rate:.1f}%")

@app.route('/deposit', methods=['GET', 'POST'])
@login_required
def deposit():
    user = user_manager.get_user(session['user_id'])
    if not user:
        return redirect(url_for('login'))
    
    payment_methods = list(PaymentMethod)
    
    if request.method == 'POST':
        try:
            amount = int(request.form.get('amount', 0))
            method = request.form.get('method', '')
            
            print(f"\n[DEPOSIT DEBUG] User: {user.id}")
            print(f"[DEPOSIT DEBUG] Amount: {amount}")
            print(f"[DEPOSIT DEBUG] Method: {method}")
            print(f"[DEPOSIT DEBUG] Saldo sebelum: {user.saldo_cash}")
            
            if amount < 10000:
                flash('Minimum deposit Rp 10.000!', 'error')
            elif amount > 100000000000000:
                flash('Maksimum deposit Rp 10.000.000!', 'error')
            else:
                # Simulasi proses pembayaran
                time.sleep(1)
                
                # Deposit berhasil
                user.saldo_cash += amount
                user.total_deposit += amount
                
                print(f"[DEPOSIT DEBUG] Saldo setelah: {user.saldo_cash}")
                
                user.deposit_history.append({
                    "amount": amount,
                    "method": method,
                    "time": datetime.now().strftime("%Y-%m-%d %H:%M:%S")
                })
                
                saved = user_manager.auto_save()
                print(f"[DEPOSIT DEBUG] Data disimpan: {saved}")
                
                flash(f'✅ Deposit Rp {amount:,} via {method} berhasil!', 'success')
                return redirect(url_for('shop'))
        except ValueError:
            flash('Jumlah deposit harus angka!', 'error')
        except Exception as e:
            flash(f'Error: {str(e)}', 'error')
    
    return render_template('deposit.html', 
                         user=user,
                         payment_methods=payment_methods)

@app.route('/shop')
@login_required
def shop():
    user = user_manager.get_user(session['user_id'])
    if not user:
        return redirect(url_for('login'))
    
    packages = game_manager.get_packages()
    
    print(f"\n[SHOP DEBUG] User: {user.id}")
    print(f"[SHOP DEBUG] Saldo cash: Rp {user.saldo_cash:,}")
    print(f"[SHOP DEBUG] Saldo chip: {user.saldo_chip:,}")
    print(f"[SHOP DEBUG] Jumlah paket: {len(packages)}")
    
    return render_template('shop.html',
                         user=user,
                         packages=packages)

@app.route('/buy_chips', methods=['POST'])
@login_required
def buy_chips():
    user_id = session['user_id']
    package_id = request.form.get('package_id')
    
    print(f"\n[ROUTE DEBUG] buy_chips called")
    print(f"[ROUTE DEBUG] User ID from session: {user_id}")
    print(f"[ROUTE DEBUG] Package ID from form: {package_id}")
    
    success, message, result = game_manager.buy_chips(user_id, package_id)
    
    if success:
        flash(message, 'success')
    else:
        flash(message, 'error')
    
    return redirect(url_for('shop'))

@app.route('/slot')
@login_required
def slot():
    user = user_manager.get_user(session['user_id'])
    if not user:
        return redirect(url_for('login'))
    
    return render_template('slot.html',
                         user=user)

@app.route('/play_slot', methods=['POST'])
@login_required
def play_slot():
    user_id = session['user_id']
    try:
        bet_amount = int(request.form.get('bet_amount', 100))
    except ValueError:
        return jsonify({'success': False, 'message': 'Taruhan harus angka!'})
    
    success, message, result = game_manager.play_slot(user_id, bet_amount)
    
    if success:
        return jsonify(result)
    else:
        return jsonify({'success': False, 'message': message})

@app.route('/profile')
@login_required
def profile():
    user = user_manager.get_user(session['user_id'])
    if not user:
        return redirect(url_for('login'))
    
    total_games = user.total_menang + user.total_kalah
    win_rate = (user.total_menang / total_games * 100) if total_games > 0 else 0
    
    recent_deposits = user.deposit_history[-5:] if user.deposit_history else []
    recent_purchases = user.purchase_history[-5:] if user.purchase_history else []
    recent_games = user.game_history[-5:] if user.game_history else []
    
    return render_template('profile.html',
                         user=user,
                         win_rate=f"{win_rate:.1f}%",
                         recent_deposits=recent_deposits,
                         recent_purchases=recent_purchases,
                         recent_games=recent_games)

@app.route('/logout')
def logout():
    user_manager.auto_save()
    session.clear()
    flash('Logout berhasil!', 'success')
    return redirect(url_for('index'))

# ============================================
# DIAGNOSTIC ROUTE - UNTUK DEBUG
# ============================================

@app.route('/debug/user')
@login_required
def debug_user():
    """Route untuk debugging user data"""
    user = user_manager.get_user(session['user_id'])
    
    if not user:
        return jsonify({'error': 'User not found'})
    
    return jsonify({
        'id': user.id,
        'nama': user.nama,
        'saldo_cash': user.saldo_cash,
        'saldo_chip': user.saldo_chip,
        'total_deposit': user.total_deposit,
        'purchase_history_count': len(user.purchase_history),
        'deposit_history_count': len(user.deposit_history),
        'data_source': user_manager.filename,
        'file_exists': os.path.exists(user_manager.filename),
        'file_size': os.path.getsize(user_manager.filename) if os.path.exists(user_manager.filename) else 0
    })

# ============================================
# ERROR HANDLERS
# ============================================

@app.errorhandler(404)
def page_not_found(e):
    return render_template('error.html', 
                         error="Halaman tidak ditemukan",
                         error_code=404), 404

@app.errorhandler(500)
def internal_error(e):
    return render_template('error.html',
                         error="Terjadi kesalahan internal server",
                         error_code=500), 500

# ============================================
# RUN APP
# ============================================

if __name__ == '__main__':
    # Buat folder jika belum ada
    if not os.path.exists('templates'):
        os.makedirs('templates')
    if not os.path.exists('static/css'):
        os.makedirs('static/css')
    if not os.path.exists('static/js'):
        os.makedirs('static/js')
    if not os.path.exists('data'):
        os.makedirs('data')
    
    # Buat file favicon placeholder
    favicon_path = 'static/favicon.ico'
    if not os.path.exists(favicon_path):
        with open(favicon_path, 'wb') as f:
            pass
    
    print("🎰 Starting Casino Simulator Web App...")
    print("🌐 Server running at: http://localhost:5000")
    print("🔧 Debug mode: ON")
    app.run(debug=True, host='0.0.0.0', port=5000)