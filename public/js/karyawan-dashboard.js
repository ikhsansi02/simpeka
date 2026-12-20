const attendanceSection = document.querySelector('.employee-attendance');
const attendanceTimezone = attendanceSection?.dataset.timezone || 'Asia/Jakarta';
const serverTimeOffset = attendanceSection ? (Number(attendanceSection.dataset.serverNow) * 1000) - Date.now() : 0;
function updateClockOutAvailability() {
    const container = document.getElementById('clockOutAvailability');
    if (!attendanceSection || !container) return;

    const opensAt = Number(attendanceSection.dataset.clockOutOpensAt);
    const deadline = Number(attendanceSection.dataset.clockOutDeadline);
    if (!Number.isFinite(opensAt) || !Number.isFinite(deadline) || opensAt <= 0 || deadline <= 0) return;

    const now = Math.floor((Date.now() + serverTimeOffset) / 1000);
    const state = now < opensAt ? 'waiting' : (now < deadline ? 'available' : 'expired');
    if (container.dataset.state === state) return;

    if (state === 'expired' && attendanceSection.dataset.clockOutPending !== '1') {
        attendanceSection.dataset.clockOutPending = '1';
        window.location.reload();
        return;
    }

    container.dataset.state = state;
    container.replaceChildren();

    if (state === 'available') {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'primary-action';
        button.id = 'clockOutButton';
        button.innerHTML = '<span>◎</span> Presensi Pulang';
        button.addEventListener('click', () => kirimPresensi('pulang'));
        container.append(button);

        const note = document.createElement('div');
        note.className = 'attendance-message';
        note.textContent = 'Batas presensi pulang sampai pukul ' + new Intl.DateTimeFormat('id-ID', {timeZone: attendanceTimezone, hour:'2-digit', minute:'2-digit', hour12:false}).format(new Date(deadline * 1000));
        container.append(note);
    } else {
        const note = document.createElement('div');
        note.className = state === 'expired' ? 'attendance-message error' : 'attendance-message';
        note.textContent = state === 'expired'
            ? 'Batas presensi pulang telah lewat. Presensimu menunggu verifikasi admin.'
            : 'Presensi pulang tersedia mulai pukul ' + new Intl.DateTimeFormat('id-ID', {timeZone: attendanceTimezone, hour:'2-digit', minute:'2-digit', hour12:false}).format(new Date(opensAt * 1000));
        container.append(note);
    }
}

function updateLiveClock() {
    if (!attendanceSection) return;
    const now = new Date(Date.now() + serverTimeOffset);
    const clock = document.getElementById('liveClock');
    const date = document.getElementById('liveDate');
    if (!clock || !date) return;
    clock.textContent = new Intl.DateTimeFormat('id-ID', {timeZone: attendanceTimezone, hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:false}).format(now);
    date.textContent = new Intl.DateTimeFormat('id-ID', {timeZone: attendanceTimezone, weekday:'long', day:'2-digit', month:'long', year:'numeric'}).format(now);
    updateClockOutAvailability();
}
updateLiveClock();
if (attendanceSection) window.setInterval(updateLiveClock, 1000);

const modalReturnFocus = new Map();
const modalFocusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
function bukaModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modalReturnFocus.set(id, document.activeElement);
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    const dialog = modal.querySelector('[role="dialog"]');
    if (!dialog) return;
    const first = dialog?.querySelector(modalFocusableSelector) || dialog;
    first?.focus();
}
function tutupModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.simpeka-modal.is-open')) document.body.style.overflow = '';
    const previous = modalReturnFocus.get(id);
    modalReturnFocus.delete(id);
    if (previous?.isConnected && !previous.disabled) previous.focus();
}
function jagaFokusModal(event) {
    if (event.key !== 'Tab') return;
    const modal = [...document.querySelectorAll('.simpeka-modal.is-open')].at(-1);
    if (!modal) return;
    const dialog = modal.querySelector('[role="dialog"]');
    if (!dialog) return;
    const items = [...dialog.querySelectorAll(modalFocusableSelector)].filter(item => item.getClientRects().length > 0);
    if (!items.length) {
        event.preventDefault();
        dialog?.focus();
        return;
    }
    const first = items[0], last = items[items.length - 1];
    if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && (document.activeElement === last || !dialog.contains(document.activeElement))) {
        event.preventDefault();
        first.focus();
    }
}
function updateLocationDisplay(latitude, longitude) {
    if (!attendanceSection) return;
    const coordinates = document.getElementById('deviceCoordinates');
    if (coordinates) coordinates.textContent = latitude.toFixed(6) + ', ' + longitude.toFixed(6);
    const officeLat = Number(attendanceSection.dataset.officeLat), officeLng = Number(attendanceSection.dataset.officeLng);
    const card = document.getElementById('locationStatusCard');
    if (attendanceSection.dataset.officeLat === '' || attendanceSection.dataset.officeLng === '' || !Number.isFinite(officeLat) || !Number.isFinite(officeLng)) {
        const distanceLabel = document.getElementById('officeDistance');
        const title = document.getElementById('locationStatusTitle');
        const detail = document.getElementById('locationStatusText');
        if (distanceLabel) distanceLabel.textContent = 'Belum tersedia';
        if (title) title.textContent = 'Lokasi kantor belum diatur';
        if (detail) detail.textContent = 'Admin perlu mengatur koordinat kantor terlebih dahulu.';
        card?.classList.add('is-error'); return;
    }
    const rad = value => value * Math.PI / 180;
    const dLat = rad(officeLat - latitude), dLng = rad(officeLng - longitude);
    const a = Math.sin(dLat/2)**2 + Math.cos(rad(latitude))*Math.cos(rad(officeLat))*Math.sin(dLng/2)**2;
    const distance = 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    const radius = Number(attendanceSection.dataset.officeRadius || 100);
    const distanceLabel = document.getElementById('officeDistance');
    const title = document.getElementById('locationStatusTitle');
    const detail = document.getElementById('locationStatusText');
    if (distanceLabel) distanceLabel.textContent = Math.round(distance) + ' meter';
    card?.classList.remove('is-error', 'is-success');
    card?.classList.add(distance <= radius ? 'is-success' : 'is-error');
    if (title) title.textContent = distance <= radius ? 'Lokasi dalam radius kantor' : 'Lokasi di luar radius kantor';
    if (detail) detail.textContent = 'Jarak ' + Math.round(distance) + ' meter dari ' + attendanceSection.dataset.officeName + '. Radius diizinkan ' + radius + ' meter.';
}
function showLocationError(message) {
    const messageBox = document.getElementById('attendanceMessage');
    if (messageBox) { messageBox.className = 'attendance-message error'; messageBox.textContent = message; }
    const card = document.getElementById('locationStatusCard');
    if (card) { card.classList.remove('is-success'); card.classList.add('is-error'); }
    const title = document.getElementById('locationStatusTitle'), detail = document.getElementById('locationStatusText');
    if (title) title.textContent = 'Lokasi tidak tersedia';
    if (detail) detail.textContent = message;
}
function periksaLokasi() {
    const title = document.getElementById('locationStatusTitle');
    const detail = document.getElementById('locationStatusText');
    if (!navigator.geolocation) { showLocationError('Browser tidak mendukung GPS.'); return; }
    if (!title || !detail || !attendanceSection) return;
    title.textContent = 'Sedang memeriksa lokasi...';
    detail.textContent = 'Mohon tunggu, perangkat sedang menentukan posisi kamu.';
    navigator.geolocation.getCurrentPosition(posisi => {
        updateLocationDisplay(posisi.coords.latitude, posisi.coords.longitude);
    }, error => {
        const message = error.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser.' : (error.code === 2 ? 'Lokasi tidak ditemukan. Pastikan GPS perangkat aktif.' : 'Permintaan lokasi terlalu lama. Coba lagi.');
        showLocationError(message);
    }, {enableHighAccuracy:true, timeout:15000, maximumAge:0});
}
async function kirimPresensi(aksi) {
    const tombol = document.getElementById(aksi === 'masuk' ? 'clockInButton' : 'clockOutButton');
    const pesan = document.getElementById('attendanceMessage');
    if (!tombol || !pesan) return;
    if (!navigator.geolocation) { showLocationError('Browser tidak mendukung GPS.'); return; }
    tombol.disabled = true; tombol.textContent = 'Mengambil lokasi GPS...'; pesan.textContent = '';
    navigator.geolocation.getCurrentPosition(async posisi => {
        const lat = posisi.coords.latitude, lng = posisi.coords.longitude;
        updateLocationDisplay(lat, lng);
        try {
            const response = await fetch(aksi === 'masuk' ? attendanceSection.dataset.clockInUrl : attendanceSection.dataset.clockOutUrl, {
                method: 'POST',
                headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':attendanceSection.dataset.csrfToken},
                body: JSON.stringify({latitude:lat, longitude:lng})
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'Presensi gagal disimpan.');
            const modalTitle = document.getElementById('attendanceModalTitle');
            const modalMessage = document.getElementById('attendanceModalMessage');
            const modalTime = document.getElementById('attendanceModalTime');
            const modalStatus = document.getElementById('attendanceModalStatus');
            if (!document.getElementById('attendanceModal')) {
                window.location.reload();
                return;
            }
            if (modalTitle) modalTitle.textContent = aksi === 'masuk' ? attendanceSection.dataset.clockInTitle : attendanceSection.dataset.clockOutTitle;
            if (modalMessage) modalMessage.textContent = data.message || 'Presensi berhasil dicatat.';
            if (modalTime) modalTime.textContent = (data.waktu || '--:--') + ' WIB';
            if (modalStatus) modalStatus.textContent = data.status || 'Tercatat';
            bukaModal('attendanceModal');
        } catch (error) {
            pesan.className = 'attendance-message error'; pesan.textContent = error.message;
            const locationTitle = document.getElementById('locationStatusTitle');
            const locationDetail = document.getElementById('locationStatusText');
            if (locationTitle) locationTitle.textContent = 'Presensi belum berhasil';
            if (locationDetail) locationDetail.textContent = error.message;
            document.getElementById('locationStatusCard')?.classList.add('is-error');
            tombol.disabled = false; tombol.textContent = aksi === 'masuk' ? '◎ Presensi Masuk' : '◎ Presensi Pulang';
        }
    }, error => {
        const message = error.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi pada browser untuk melanjutkan presensi.' : (error.code === 2 ? 'Lokasi tidak ditemukan. Pastikan GPS perangkat aktif.' : 'Permintaan lokasi terlalu lama. Coba lagi.');
        showLocationError(message);
        tombol.disabled = false; tombol.textContent = aksi === 'masuk' ? '◎ Presensi Masuk' : '◎ Presensi Pulang';
    }, {enableHighAccuracy:true, timeout:15000, maximumAge:0});
}
function escapeSummary(value) {
    return String(value || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function bukaKonfirmasiCuti() {
    const form = document.querySelector('.leave-form');
    if (!form || !form.reportValidity()) return;
    const data = new FormData(form), mulai = data.get('tanggal_mulai'), selesai = data.get('tanggal_selesai');
    if (selesai < mulai) { alert('Tanggal selesai harus sama atau setelah tanggal mulai.'); return; }
    const durasi = Math.round((new Date(selesai+'T00:00:00') - new Date(mulai+'T00:00:00')) / 86400000) + 1;
    const format = value => new Intl.DateTimeFormat('id-ID', {day:'2-digit', month:'short', year:'numeric'}).format(new Date(value+'T00:00:00'));
    const summary = document.getElementById('leaveConfirmSummary');
    if (!summary) return;
    summary.innerHTML =
        '<div><span>Jenis cuti</span><strong>'+escapeSummary(data.get('jenis_cuti'))+'</strong></div>' +
        '<div><span>Durasi</span><strong>'+durasi+' hari kalender</strong></div>' +
        '<div><span>Tanggal</span><strong>'+format(mulai)+' – '+format(selesai)+'</strong></div>' +
        '<div><span>Alasan</span><strong>'+escapeSummary(data.get('alasan'))+'</strong></div>';
    bukaModal('leaveConfirmModal');
}
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        const openModal = [...document.querySelectorAll('.simpeka-modal.is-open')].at(-1);
        if (openModal) tutupModal(openModal.id);
    }
    jagaFokusModal(event);
});