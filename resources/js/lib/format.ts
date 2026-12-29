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