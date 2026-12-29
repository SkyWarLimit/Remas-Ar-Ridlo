export function formatRupiah(amount: number | string | null | undefined): string {
    const value = Number(amount ?? 0);
    if (!Number.isFinite(value)) return 'Rp 0';
    return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
}

export function formatKg(kg: number | string | null | undefined): string {
    const value = Number(kg ?? 0);
    if (!Number.isFinite(value)) return '0,00 kg';
    return (
        new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(value) + ' kg'
    );
}

export function formatDate(value: string | null | undefined): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

export function formatShortDate(value: string | null | undefined): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
    }).format(date);
}

export function formatDateTime(value: string | null | undefined): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return (
        new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date) + ' WIB'
    );
}

export function roleLabel(role: string | null | undefined): string {
    const map: Record<string, string> = {
        system_admin: 'System Admin',
        operator: 'Operator',
        pengawas: 'Pengawas',
    };
    return map[role ?? ''] ?? (role || '-');
}

export function scheduleTypeLabel(type: string | null | undefined): string {
    const map: Record<string, string> = {
        pengajian_ahad_subuh: 'Pengajian Ahad Subuh',
        pengajian_ahad_maghrib: 'Pengajian Ahad Maghrib',
        khotib_jumat: 'Khotib Jumat',
        kajian_rutin: 'Kajian Rutin',
    };
    return map[type ?? ''] ?? (type || '-');
}

export function eventCategoryLabel(category: string | null | undefined): string {
    const map: Record<string, string> = {
        ramadan: 'Ramadan',
        idul_adha: 'Idul Adha',
        maulid: 'Maulid Nabi',
        isra_miraj: "Isra' Mi'raj",
        umum: 'Kegiatan Umum',
    };
    return map[category ?? ''] ?? (category || '-');
}

export function qurbanAnimalTypeLabel(type: string | null | undefined): string {
    const map: Record<string, string> = {
        sapi: 'Sapi',
        kambing: 'Kambing',
        domba: 'Domba',
    };
    return map[type ?? ''] ?? (type || '-');
}

export function qurbanAnimalStatusLabel(status: string | null | undefined): string {
    const map: Record<string, string> = {
        registered: 'Terdaftar',
        paid: 'Siap Sembelih',
        slaughtered: 'Disembelih',
        distributed: 'Terdistribusi',
        cancelled: 'Dibatalkan',
    };
    return map[status ?? ''] ?? (status || '-');
}

export function qurbanAnimalStatusClass(status: string | null | undefined): string {
    const map: Record<string, string> = {
        registered: 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]',
        paid: 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]',
        slaughtered: 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]',
        distributed: 'border-[#065F46]/30 bg-[#D1FAE5] text-[#065F46]',
        cancelled: 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]',
    };
    return map[status ?? ''] ?? 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]';
}

export function qurbanPaymentStatusLabel(status: string | null | undefined): string {
    const map: Record<string, string> = {
        unpaid: 'Belum Lunas',
        partial: 'Cicilan / DP',
        paid: 'Lunas',
    };
    return map[status ?? ''] ?? (status || '-');
}

export function qurbanPaymentStatusClass(status: string | null | undefined): string {
    const map: Record<string, string> = {
        unpaid: 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]',
        partial: 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]',
        paid: 'border-[#A7F3D0] bg-[#ECFDF5] text-[#065F46]',
    };
    return map[status ?? ''] ?? 'border-[#E7E5E4] bg-[#F5F5F4] text-[#57534E]';
}