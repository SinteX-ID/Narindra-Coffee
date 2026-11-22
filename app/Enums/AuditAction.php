<?php

namespace App\Enums;

enum AuditAction: string
{
    case LoginFailed = 'login_failed';
    case ProductPriceChanged = 'product_price_changed';
    case UserCreated = 'user_created';
    case UserUpdated = 'user_updated';
    case UserDeleted = 'user_deleted';
    case UserPasswordReset = 'user_password_reset';
    case SettingUpdated = 'setting_updated';
    case OrderCancelled = 'order_cancelled';
    case ReceiptReprinted = 'receipt_reprinted';
    case ShiftClosed = 'shift_closed';
    case CashVariance = 'cash_variance';

    public function label(): string
    {
        return match ($this) {
            self::LoginFailed => 'Login gagal',
            self::ProductPriceChanged => 'Ubah harga produk',
            self::UserCreated => 'Tambah pengguna',
            self::UserUpdated => 'Ubah pengguna',
            self::UserDeleted => 'Hapus pengguna',
            self::UserPasswordReset => 'Reset password',
            self::SettingUpdated => 'Ubah pengaturan',
            self::OrderCancelled => 'Pembatalan order',
            self::ReceiptReprinted => 'Cetak ulang struk',
            self::ShiftClosed => 'Tutup shift',
            self::CashVariance => 'Selisih kas',
        };
    }
}
