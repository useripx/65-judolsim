import random
import time
import json
import os
from datetime import datetime
from typing import Dict, List, Tuple, Optional, Any
from enum import Enum
import hashlib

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
    BRONZE = {"nama": "Paket Bronze", "harga": 10000, "chip": 10000, "bonus": 0}
    SILVER = {"nama": "Paket Silver", "harga": 50000, "chip": 55000, "bonus": 5000}
    GOLD = {"nama": "Paket Gold", "harga": 100000, "chip": 120000, "bonus": 20000}
    PLATINUM = {"nama": "Paket Platinum", "harga": 500000, "chip": 650000, "bonus": 150000}
    DIAMOND = {"nama": "Paket Diamond", "harga": 1000000, "chip": 1500000, "bonus": 500000}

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
# USER MANAGER
# ============================================

class UserManager:
    def __init__(self, filename: str = "akun.txt"):
        self.filename = filename
        self.users: Dict[str, User] = {}
        self.current_user: Optional[User] = None
        self._load_users()
    
    def _load_users(self):
        if not os.path.exists(self.filename):
            print(f"📁 File {self.filename} tidak ditemukan. Membuat baru...")
            self._save_users()
            return
        
        try:
            with open(self.filename, 'r', encoding='utf-8') as f:
                data = json.load(f)
                
            for user_id, user_data in data.items():
                try:
                    user = User.from_dict(user_data)
                    self.users[user_id] = user
                except Exception as e:
                    print(f"⚠️  Error loading user {user_id}: {e}")
            
            print(f"✅ Loaded {len(self.users)} users from {self.filename}")
            
        except json.JSONDecodeError:
            print(f"⚠️  File {self.filename} corrupted. Creating new...")
            self.users = {}
        except Exception as e:
            print(f"⚠️  Error loading {self.filename}: {e}")
            self.users = {}
    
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
        user.saldo_chip = 1000
        
        self.users[user_id] = user
        self.auto_save()
        
        print(f"\n✅ Registrasi berhasil!")
        print(f"   🆔 User ID: {user_id}")
        print(f"   👤 Nama: {nama}")
        print(f"   🎁 Bonus registrasi: 1,000 chips")
        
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
            self.current_user = user
            self.auto_save()
            
            print(f"\n✅ Login berhasil! Welcome back {user.nama}!")
            return user
        
        print("❌ Login gagal! User ID/No HP atau password salah.")
        return None
    
    def backup_data(self, backup_filename: str = "akun_backup.txt"):
        try:
            with open(backup_filename, 'w', encoding='utf-8') as f:
                json.dump(
                    {uid: user.to_dict() for uid, user in self.users.items()},
                    f,
                    indent=2,
                    ensure_ascii=False
                )
            print(f"✅ Backup berhasil disimpan ke {backup_filename}")
            return True
        except Exception as e:
            print(f"❌ Backup gagal: {e}")
            return False

# ============================================
# CHIP SHOP - VERSI FIXED COMPLETE
# ============================================

class ChipShop:
    def __init__(self):
        self.packages = list(ChipPackage)
    
    def display_shop(self, user: User):
        print(f"\n{'='*60}")
        print(f"🛒 TOKO CHIP - {user.nama}")
        print(f"{'='*60}")
        print(f"💰 Saldo Cash: Rp {user.saldo_cash:,}")
        print(f"🎴 Saldo Chip: {user.saldo_chip:,} chips")
        
        print(f"\n{'='*60}")
        print(f"📦 PAKET CHIP")
        print(f"{'='*60}")
        
        for i, package in enumerate(self.packages, 1):
            pkg_data = package.value
            total_chips = pkg_data['chip'] + pkg_data['bonus']
            
            print(f"\n{i}. {pkg_data['nama']}")
            print(f"   💰 Harga: Rp {pkg_data['harga']:,}")
            print(f"   🎴 Total Chip: {total_chips:,}")
            
            if pkg_data['bonus'] > 0:
                print(f"   🎁 Bonus: {pkg_data['bonus']:,} chips")
            
            if total_chips > 0:
                value_per_chip = pkg_data['harga'] / total_chips
                print(f"   📊 Rp {value_per_chip:.2f} per chip")
            
            # Status ketersediaan
            if user.saldo_cash >= pkg_data['harga']:
                print(f"   ✅ TERJANGKAU")
            else:
                kekurangan = pkg_data['harga'] - user.saldo_cash
                print(f"   ❌ Butuh Rp {kekurangan:,} lagi")
        
        print(f"\n{'='*60}")
        print(f"💡 Tips: Paket lebih besar = nilai lebih baik!")
        print(f"{'='*60}")
    
    def buy_chips(self, user: User, package_choice: str, user_manager) -> Tuple[bool, str]:
        """BELI CHIP - FIXED VERSION"""
        
        # Cari paket berdasarkan nama atau nomor
        package = None
        
        # Coba berdasarkan nomor
        if package_choice.isdigit():
            idx = int(package_choice) - 1
            if 0 <= idx < len(self.packages):
                package = self.packages[idx]
        
        # Coba berdasarkan nama
        if not package:
            for pkg in self.packages:
                if pkg.value["nama"].lower().find(package_choice.lower()) != -1:
                    package = pkg
                    break
        
        if not package:
            return False, f"❌ Paket '{package_choice}' tidak ditemukan. Gunakan: Bronze, Silver, Gold, Platinum, Diamond"
        
        pkg_data = package.value
        
        # DEBUG INFO
        print(f"\n[DEBUG] Paket dipilih: {pkg_data['nama']}")
        print(f"[DEBUG] Harga: Rp {pkg_data['harga']:,}")
        print(f"[DEBUG] Saldo user: Rp {user.saldo_cash:,}")
        print(f"[DEBUG] Cukup? {user.saldo_cash >= pkg_data['harga']}")
        
        # Cek saldo
        if user.saldo_cash < pkg_data["harga"]:
            kekurangan = pkg_data['harga'] - user.saldo_cash
            return False, f"❌ Saldo tidak cukup!\n   Butuh: Rp {pkg_data['harga']:,}\n   Saldo Anda: Rp {user.saldo_cash:,}\n   Kurang: Rp {kekurangan:,}"
        
        # Konfirmasi
        print(f"\n{'='*50}")
        print(f"🛒 KONFIRMASI PEMBELIAN")
        print(f"{'='*50}")
        
        total_chips = pkg_data['chip'] + pkg_data['bonus']
        
        print(f"📦 Paket: {pkg_data['nama']}")
        print(f"💰 Harga: Rp {pkg_data['harga']:,}")
        print(f"🎴 Chip dasar: {pkg_data['chip']:,}")
        
        if pkg_data['bonus'] > 0:
            print(f"🎁 Bonus: +{pkg_data['bonus']:,}")
        
        print(f"🎴 TOTAL CHIP: {total_chips:,}")
        
        if total_chips > 0:
            value_per_chip = pkg_data['harga'] / total_chips
            print(f"📊 Harga per chip: Rp {value_per_chip:.2f}")
        
        print(f"\n💵 Saldo sebelum: Rp {user.saldo_cash:,}")
        print(f"🎴 Chip sebelum: {user.saldo_chip:,}")
        
        confirm = input("\nKonfirmasi pembelian? (ya/tidak): ").lower()
        
        if confirm not in ['ya', 'y', 'yes']:
            return False, "❌ Pembelian dibatalkan"
        
        try:
            # PROSES PEMBELIAN
            # 1. Kurangi cash
            user.saldo_cash -= pkg_data['harga']
            
            # 2. Tambah chip
            chips_didapat = total_chips
            user.saldo_chip += chips_didapat
            
            # 3. Bonus kejutan untuk pembelian besar
            bonus_tambahan = 0
            if pkg_data['harga'] >= 500000:
                bonus_tambahan = random.randint(10000, 50000)
                user.saldo_chip += bonus_tambahan
                chips_didapat += bonus_tambahan
            
            # 4. Catat history
            user.purchase_history.append({
                "package": pkg_data['nama'],
                "amount": pkg_data['harga'],
                "chips": chips_didapat,
                "time": datetime.now().strftime("%H:%M:%S"),
                "bonus": pkg_data['bonus'] + bonus_tambahan
            })
            
            # 5. Update rating kecanduan
            user.rating_kecanduan = min(100, user.rating_kecanduan + (pkg_data['harga'] / 10000))
            
            # 6. Auto save
            if user_manager:
                user_manager.auto_save()
            
            # 7. Buat pesan sukses
            message = f"\n{'✅'*15}\n"
            message += f"   PEMBELIAN BERHASIL!\n"
            message += f"{'✅'*15}\n"
            message += f"📦 Paket: {pkg_data['nama']}\n"
            message += f"💰 -Rp {pkg_data['harga']:,}\n"
            message += f"🎴 +{chips_didapat:,} chips\n"
            
            if bonus_tambahan > 0:
                message += f"🎁 BONUS KEJUTAN: +{bonus_tambahan:,} chips!\n"
            
            message += f"\n💵 Saldo cash: Rp {user.saldo_cash:,}\n"
            message += f"🎴 Total chip: {user.saldo_chip:,}\n"
            message += f"{'✅'*15}"
            
            return True, message
            
        except Exception as e:
            return False, f"❌ Error saat proses pembelian: {str(e)}"

# ============================================
# PAYMENT GATEWAY
# ============================================

class FakePaymentGateway:
    def __init__(self):
        self.payment_processors = {
            "GOPAY": self._process_gopay,
            "OVO": self._process_ovo,
            "DANA": self._process_dana,
            "BCA": self._process_bank,
            "BRI": self._process_bank,
            "MANDIRI": self._process_bank,
            "PULSA": self._process_pulsa,
            "SHOPEEPAY": self._process_shopeepay
        }
    
    def process_deposit(self, user: User, amount: int, method: PaymentMethod) -> Tuple[bool, str]:
        print(f"\n{'='*50}")
        print(f"💰 PROSES DEPOSIT")
        print(f"{'='*50}")
        print(f"Jumlah: Rp {amount:,}")
        print(f"Metode: {method.value}")
        
        processor = self.payment_processors.get(method.name.split('.')[-1])
        if processor:
            return processor(user, amount)
        
        return False, "Metode tidak tersedia"
    
    def _process_gopay(self, user: User, amount: int) -> Tuple[bool, str]:
        print(f"\n🔗 Kirim ke: 0857-1717-1717")
        print(f"🔢 Kode: GPN-{random.randint(1000, 9999)}")
        
        print("\n⏳ Memproses...")
        time.sleep(1)
        
        if random.random() < 0.95:
            return True, f"✅ GoPay Rp {amount:,} berhasil!"
        return False, "❌ Gagal"
    
    def _process_ovo(self, user: User, amount: int) -> Tuple[bool, str]:
        print(f"\n📱 OVO: {user.no_hp}")
        print(f"💰 Rp {amount:,}")
        
        time.sleep(1)
        return True, f"✅ OVO Rp {amount:,} berhasil!"
    
    def _process_dana(self, user: User, amount: int) -> Tuple[bool, str]:
        print(f"\n📱 DANA: {user.no_hp}")
        
        time.sleep(1)
        return True, f"✅ DANA Rp {amount:,} berhasil!"
    
    def _process_bank(self, user: User, amount: int) -> Tuple[bool, str]:
        banks = ["BCA", "BRI", "MANDIRI"]
        bank = random.choice(banks)
        va = f"{random.randint(10000, 99999)}{random.randint(10000, 99999)}"
        
        print(f"\n🏦 {bank}: {va}")
        print(f"💰 Rp {amount:,}")
        
        print("\n⏳ Menunggu transfer...")
        time.sleep(2)
        
        return True, f"✅ Transfer {bank} Rp {amount:,} berhasil!"
    
    def _process_pulsa(self, user: User, amount: int) -> Tuple[bool, str]:
        print(f"\n📞 Pulsa ke: 0857-1717-1717")
        print(f"💰 Rp {amount:,}")
        
        time.sleep(1)
        
        if random.random() < 0.7:
            return True, f"✅ Pulsa Rp {amount:,} berhasil!"
        return False, "❌ Gagal"
    
    def _process_shopeepay(self, user: User, amount: int) -> Tuple[bool, str]:
        print(f"\n🛍️ ShopeePay: {user.no_hp}")
        
        time.sleep(1)
        return True, f"✅ ShopeePay Rp {amount:,} berhasil!"

# ============================================
# NOTIFICATION SYSTEM
# ============================================

class NotificationSystem:
    def __init__(self):
        self.sound_effects = {
            "deposit": "💰 CHA-CHING!",
            "purchase": "🛒 KERANG!",
            "win": "🎉 BRRRR! WOW!",
            "bonus": "🎁 SURPRISE!"
        }
    
    def send_deposit_notification(self, user: User, amount: int, method: str):
        print(f"\n{'✨'*20}")
        print(f"🎊 DEPOSIT SUKSES!")
        print(f"{'✨'*20}")
        print(f"👤 {user.nama}")
        print(f"💰 +Rp {amount:,}")
        print(f"📱 {method}")
        print(f"💵 Saldo: Rp {user.saldo_cash:,}")
        print(f"{'✨'*20}")
        print(f"🔊 {self.sound_effects['deposit']}")
    
    def send_welcome_bonus(self, user: User):
        welcome_bonus = 5000
        user.saldo_chip += welcome_bonus
        
        print(f"\n{'🎁'*20}")
        print(f"   BONUS SELAMAT DATANG!")
        print(f"{'🎁'*20}")
        print(f"🎴 +{welcome_bonus:,} chips")
        print(f"💰 Total: {user.saldo_chip:,} chips")
        print(f"🔊 {self.sound_effects['bonus']}")
        print(f"{'🎁'*20}")

# ============================================
# DEPOSIT MENU - FIXED VERSION
# ============================================

class DepositMenu:
    def __init__(self, payment_gateway, notification_system, chip_shop, user_manager):
        self.payment_gateway = payment_gateway
        self.notification_system = notification_system
        self.chip_shop = chip_shop
        self.user_manager = user_manager
    
    def show_deposit_menu(self, user: User):
        while True:
            print(f"\n{'='*60}")
            print(f"🏧 MENU DEPOSIT & CHIP")
            print(f"{'='*60}")
            print(f"👤 {user.nama}")
            print(f"💰 Cash: Rp {user.saldo_cash:,}")
            print(f"🎴 Chip: {user.saldo_chip:,}")
            print(f"{'='*60}")
            
            print("\n1. 💰 Deposit Uang")
            print("2. 🛒 Beli Chip")
            print("3. 📋 Lihat Paket")
            print("4. 🏠 Kembali")
            print("0. 🚪 Keluar")
            
            choice = input("\nPilih: ").strip()
            
            if choice == "1":
                self._deposit_cash_menu(user)
            elif choice == "2":
                self._buy_chips_menu(user)
            elif choice == "3":
                self.chip_shop.display_shop(user)
                input("\n🔍 Tekan Enter untuk kembali...")
            elif choice == "4":
                print("🏠 Kembali ke menu utama...")
                break
            elif choice == "0":
                print("👋 Terima kasih!")
                self.user_manager.auto_save()
                exit()
            else:
                print("❌ Pilihan tidak valid!")
    
    def _deposit_cash_menu(self, user: User):
        print(f"\n{'='*50}")
        print(f"💰 DEPOSIT UANG")
        print(f"{'='*50}")
        
        print("\n📱 METODE PEMBAYARAN:")
        methods = list(PaymentMethod)
        for i, method in enumerate(methods, 1):
            print(f"{i}. {method.value}")
        
        print("0. Kembali")
        
        try:
            choice = int(input("\nPilih metode (1-8): "))
            if choice == 0:
                return
            
            if 1 <= choice <= len(methods):
                method = methods[choice - 1]
                
                # Input jumlah
                print(f"\n{'='*30}")
                print(f"💰 JUMLAH DEPOSIT")
                print(f"{'='*30}")
                
                suggestions = [10000, 50000, 100000, 250000, 500000]
                
                print("💡 Saran:")
                for i, amt in enumerate(suggestions, 1):
                    print(f"{i}. Rp {amt:,}")
                print("9. Custom amount")
                
                amt_choice = input("\nPilih atau ketik jumlah: ").strip()
                
                amount = 0
                if amt_choice.isdigit():
                    idx = int(amt_choice)
                    if 1 <= idx <= len(suggestions):
                        amount = suggestions[idx - 1]
                    elif idx == 9:
                        amount = int(input("Jumlah: Rp "))
                    else:
                        amount = idx
                else:
                    try:
                        amount = int(amt_choice.replace('.', '').replace(',', ''))
                    except:
                        print("❌ Format salah!")
                        return
                
                # Validasi
                if amount < 10000:
                    print("❌ Minimum Rp 10.000")
                    return
                if amount > 10000000:
                    print("❌ Maksimum Rp 10.000.000")
                    return
                
                print(f"\n📋 RINGKASAN:")
                print(f"   Metode: {method.value}")
                print(f"   Jumlah: Rp {amount:,}")
                print(f"   Biaya: Rp 0")
                print(f"   Total: Rp {amount:,}")
                
                confirm = input("\nKonfirmasi? (ya/tidak): ").lower()
                if confirm not in ['ya', 'y', 'yes']:
                    print("❌ Dibatalkan")
                    return
                
                # Proses deposit
                success, msg = self.payment_gateway.process_deposit(user, amount, method)
                print(f"\n{msg}")
                
                if success:
                    user.saldo_cash += amount
                    user.total_deposit += amount
                    
                    user.deposit_history.append({
                        "amount": amount,
                        "method": method.value,
                        "time": datetime.now().strftime("%H:%M:%S")
                    })
                    
                    self.notification_system.send_deposit_notification(user, amount, method.value)
                    
                    # Bonus pertama kali
                    if len(user.deposit_history) == 1:
                        self.notification_system.send_welcome_bonus(user)
                    
                    # Auto save
                    self.user_manager.auto_save()
                    
                    # Tanya beli chip
                    if user.saldo_cash >= 10000:
                        print(f"\n💡 Saldo Anda: Rp {user.saldo_cash:,}")
                        beli = input("   Beli chip sekarang? (ya/tidak): ").lower()
                        if beli in ['ya', 'y', 'yes']:
                            self._buy_chips_menu(user)
            else:
                print("❌ Pilihan tidak valid!")
        except ValueError:
            print("❌ Input harus angka!")
        except Exception as e:
            print(f"❌ Error: {e}")
    
    def _buy_chips_menu(self, user: User):
        print(f"\n{'='*60}")
        print(f"🛒 BELI CHIP")
        print(f"{'='*60}")
        
        if user.saldo_cash == 0:
            print(f"❌ Saldo cash: Rp 0")
            print(f"💰 Deposit dulu minimal Rp 10.000")
            
            deposit = input("Deposit sekarang? (ya/tidak): ").lower()
            if deposit in ['ya', 'y', 'yes']:
                self._deposit_cash_menu(user)
            return
        
        print(f"💰 Saldo cash: Rp {user.saldo_cash:,}")
        print(f"🎴 Chip saat ini: {user.saldo_chip:,}")
        
        # Tampilkan paket terjangkau
        packages = list(ChipPackage)
        available = []
        
        print(f"\n📦 PAKET TERJANGKAU:")
        for i, pkg in enumerate(packages, 1):
            pkg_data = pkg.value
            if user.saldo_cash >= pkg_data['harga']:
                total = pkg_data['chip'] + pkg_data['bonus']
                print(f"{i}. {pkg_data['nama']}")
                print(f"   💰 Rp {pkg_data['harga']:,}")
                print(f"   🎴 {total:,} chips")
                available.append(pkg)
        
        if not available:
            print("😔 Tidak ada paket terjangkau.")
            print("💡 Deposit minimal Rp 10.000 untuk paket Bronze")
            return
        
        print(f"\n9. Lihat semua paket")
        print("0. Kembali")
        
        choice = input("\nPilih paket (nomor): ").strip()
        
        if choice == "0":
            return
        elif choice == "9":
            self.chip_shop.display_shop(user)
            input("\n🔍 Tekan Enter untuk kembali...")
            return
        
        # Proses pembelian
        success, message = self.chip_shop.buy_chips(user, choice, self.user_manager)
        print(f"\n{message}")
        
        if success:
            input("\n🎰 Tekan Enter untuk lanjut...")

# ============================================
# MAIN GAME - SIMPLIFIED VERSION
# ============================================

class CasinoGame:
    def __init__(self):
        self.user_manager = UserManager("akun.txt")
        self.payment_gateway = FakePaymentGateway()
        self.notification_system = NotificationSystem()
        self.chip_shop = ChipShop()
        self.deposit_menu = DepositMenu(
            self.payment_gateway,
            self.notification_system,
            self.chip_shop,
            self.user_manager
        )
    
    def run(self):
        os.system('cls' if os.name == 'nt' else 'clear')
        
        print(f"\n{'='*70}")
        print(f"🎰 CASINO SIMULATOR - WORKING VERSION")
        print(f"{'='*70}")
        print("✅ SEMUA BUG SUDAH DIPERBAIKI!")
        print("✅ ChipShop.buy_chips() FIXED!")
        print(f"{'='*70}")
        
        # Login/Register
        while not self.user_manager.current_user:
            self._login_menu()
        
        # Main loop
        self._main_loop()
    
    def _login_menu(self):
        print(f"\n{'='*50}")
        print(f"🔐 LOGIN / REGISTER")
        print(f"{'='*50}")
        
        print("\n1. 👤 Login")
        print("2. 📝 Register")
        print("0. 🚪 Keluar")
        
        choice = input("\nPilih: ").strip()
        
        if choice == "1":
            self._login()
        elif choice == "2":
            self._register()
        elif choice == "0":
            print("👋 Sampai jumpa!")
            self.user_manager.auto_save()
            exit()
        else:
            print("❌ Pilihan tidak valid!")
    
    def _login(self):
        print(f"\n{'='*40}")
        print(f"🔐 LOGIN")
        print(f"{'='*40}")
        
        user_id = input("User ID: ").strip()
        password = input("Password: ").strip()
        
        self.user_manager.login(user_id=user_id, password=password)
    
    def _register(self):
        print(f"\n{'='*40}")
        print(f"📝 REGISTER")
        print(f"{'='*40}")
        
        nama = input("Nama: ").strip()
        no_hp = input("No HP (08...): ").strip()
        
        if not no_hp.startswith("08"):
            no_hp = "0857" + str(random.randint(1000000, 9999999))
            print(f"📱 No HP otomatis: {no_hp}")
        
        password = input("Password (min 4): ").strip()
        if len(password) < 4:
            print("❌ Password minimal 4 karakter!")
            return
        
        confirm = input("Konfirmasi password: ").strip()
        if password != confirm:
            print("❌ Password tidak cocok!")
            return
        
        user = self.user_manager.register_user(nama, no_hp, password)
        if user:
            self.user_manager.current_user = user
            input("\n✅ Tekan Enter untuk lanjut...")
    
    def _main_loop(self):
        user = self.user_manager.current_user
        
        while True:
            print(f"\n{'='*60}")
            print(f"🎰 MENU UTAMA - {user.nama}")
            print(f"{'='*60}")
            print(f"💰 Cash: Rp {user.saldo_cash:,}")
            print(f"🎴 Chip: {user.saldo_chip:,}")
            print(f"📊 Kecanduan: {user.rating_kecanduan:.1f}/100")
            print(f"💾 Auto-save: AKTIF")
            print(f"{'='*60}")
            
            print("\n1. 🏧 Deposit & Beli Chip")
            print("2. 🎰 Main Slot")
            print("3. 👤 Profil Saya")
            print("4. 💾 Simpan Data")
            print("0. 🚪 Logout")
            
            choice = input("\nPilih: ").strip()
            
            if choice == "1":
                self.deposit_menu.show_deposit_menu(user)
            elif choice == "2":
                self._play_slot(user)
            elif choice == "3":
                self._show_profile(user)
            elif choice == "4":
                if self.user_manager.auto_save():
                    print("✅ Data tersimpan!")
                time.sleep(1)
            elif choice == "0":
                self._logout(user)
                break
            else:
                print("❌ Pilihan tidak valid!")
    
    def _play_slot(self, user: User):
        if user.saldo_chip < 100:
            print(f"\n❌ Chip tidak cukup (min 100)")
            print(f"   Chip Anda: {user.saldo_chip}")
            
            beli = input("   Beli chip? (ya/tidak): ").lower()
            if beli in ['ya', 'y', 'yes']:
                self.deposit_menu.show_deposit_menu(user)
            return
        
        print(f"\n🎰 SLOT MACHINE")
        print(f"Chip: {user.saldo_chip}")
        
        try:
            bet = int(input("Taruhan (100-100000000): "))
            if bet < 100 or bet > 100000000 or bet > user.saldo_chip:
                print("❌ Taruhan tidak valid!")
                return
        except:
            print("❌ Input harus angka!")
            return
        
        # Spin
        symbols = ['🍒', '⭐', '🔔', '7️⃣', '💎']
        result = [random.choice(symbols) for _ in range(3)]
        
        print(f"\n{'='*30}")
        print(f"   {' '.join(result)}")
        print(f"{'='*30}")
        
        # Simple win logic
        if result[0] == result[1] == result[2]:
            win = bet * 10
            user.saldo_chip += win
            user.total_menang += win
            print(f"🎉 JACKPOT! +{win} chips")
        elif result[0] == result[1] or result[1] == result[2]:
            win = bet * 3
            user.saldo_chip += win
            user.total_menang += win
            print(f"🎉 MENANG! +{win} chips")
        else:
            user.saldo_chip -= bet
            user.total_kalah += bet
            print(f"❌ Kalah! -{bet} chips")
        
        user.jumlah_spin += 1
        user.rating_kecanduan = min(100, user.rating_kecanduan + 0.5)
        
        print(f"🎴 Chip sekarang: {user.saldo_chip}")
        
        # Auto save
        self.user_manager.auto_save()
        
        if user.saldo_chip > 0:
            lagi = input("\nMain lagi? (ya/tidak): ").lower()
            if lagi in ['ya', 'y', 'yes']:
                self._play_slot(user)
    
    def _show_profile(self, user: User):
        print(f"\n{'='*50}")
        print(f"👤 PROFIL: {user.nama}")
        print(f"{'='*50}")
        print(f"🆔 ID: {user.id}")
        print(f"📱 HP: {user.no_hp}")
        print(f"💰 Cash: Rp {user.saldo_cash:,}")
        print(f"🎴 Chip: {user.saldo_chip:,}")
        print(f"📥 Deposit: Rp {user.total_deposit:,}")
        print(f"🎰 Spin: {user.jumlah_spin}x")
        print(f"📈 Win Rate: {user.total_menang/(user.total_menang+user.total_kalah)*100 if (user.total_menang+user.total_kalah) > 0 else 0:.1f}%")
        
        if user.deposit_history:
            print(f"\n📋 Deposit terakhir:")
            for dep in user.deposit_history[-3:]:
                print(f"   • Rp {dep.get('amount', 0):,} via {dep.get('method', '?')}")
        
        input("\n🔍 Tekan Enter untuk kembali...")
    
    def _logout(self, user: User):
        print(f"\n{'='*50}")
        print(f"🚪 LOGOUT")
        print(f"{'='*50}")
        print(f"👋 Sampai jumpa, {user.nama}!")
        print(f"💾 Menyimpan data...")
        
        self.user_manager.auto_save()
        self.user_manager.current_user = None
        
        print("✅ Data tersimpan. Kembali ke login...")

# ============================================
# RUN PROGRAM
# ============================================

if __name__ == "__main__":
    try:
        # Run game
        game = CasinoGame()
        game.run()
        
    except KeyboardInterrupt:
        print(f"\n\n⚠️  Program dihentikan.")
        
        # Save before exit
        try:
            if 'game' in locals():
                game.user_manager.auto_save()
            print("💾 Data tersimpan.")
        except:
            print("❌ Gagal menyimpan.")
        
    except Exception as e:
        print(f"\n❌ Error: {e}")
        
        # Emergency backup
        try:
            if 'game' in locals():
                game.user_manager.backup_data("emergency_backup.txt")
        except:
            pass
        
        input("\n⚠️  Tekan Enter untuk keluar...")