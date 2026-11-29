import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'

vi.mock('vue-router', () => ({ useRouter: () => ({ push: vi.fn() }) }))
vi.mock('../../plugins/axios', () => ({
    default: { get: vi.fn(), post: vi.fn(), put: vi.fn(), delete: vi.fn() },
}))

import api from '../../plugins/axios'
import BukuView from '../BukuView.vue'

const buku = { id: 1, judul: 'Pemrograman Laravel', penulis: 'Budi', tahun_terbit: 2024, isbn: '9786021234567', stok: 5 }
const bukuHabis = { ...buku, id: 2, judul: 'Buku Habis', isbn: '9786021234568', stok: 0 }
const pinjamanAktif = { id: 10, buku_id: 1, jatuh_tempo: '2026-12-06', dikembalikan_pada: null, buku: { id: 1, judul: 'Pemrograman Laravel' } }

// GET dijawab sesuai alamatnya: /buku -> daftar buku, /peminjaman -> daftar pinjaman
const siapkanGet = ({ bukus = [buku], pinjaman = [] } = {}) => {
    api.get.mockImplementation(async (url) => ({ data: { data: url === '/peminjaman' ? pinjaman : bukus } }))
}

describe('BukuView.vue (peminjaman)', () => {
    beforeEach(() => {
        vi.clearAllMocks()
        window.scrollTo = vi.fn()
        siapkanGet()
    })

    it('memuat panel Pinjaman Saya dari GET /peminjaman', async () => {
        siapkanGet({ pinjaman: [pinjamanAktif] })
        const wrapper = mount(BukuView)
        await flushPromises()

        expect(api.get).toHaveBeenCalledWith('/peminjaman')
        expect(wrapper.text()).toContain('1/3 pinjaman aktif')
        expect(wrapper.text()).toContain('2026-12-06')
    })

    it('klik Pinjam memanggil POST /buku/{id}/pinjam lalu memuat ulang data', async () => {
        api.post.mockResolvedValue({ data: {} })
        const wrapper = mount(BukuView)
        await flushPromises()
        api.get.mockClear()

        await wrapper.find('button.pinjam').trigger('click')
        await flushPromises()

        expect(api.post).toHaveBeenCalledWith('/buku/1/pinjam')
        expect(api.get).toHaveBeenCalledWith('/peminjaman')
        expect(wrapper.text()).toContain('berhasil dipinjam')
    })

    it('tombol Pinjam nonaktif saat stok 0', async () => {
        siapkanGet({ bukus: [bukuHabis] })
        const wrapper = mount(BukuView)
        await flushPromises()

        expect(wrapper.find('button.pinjam').attributes('disabled')).toBeDefined()
    })

    it('menampilkan pesan 422 dari server saat batas pinjaman tercapai', async () => {
        api.post.mockRejectedValue({
            response: { status: 422, data: { errors: { buku: ['Batas 3 pinjaman aktif sudah tercapai.'] } } },
        })
        const wrapper = mount(BukuView)
        await flushPromises()

        await wrapper.find('button.pinjam').trigger('click')
        await flushPromises()

        expect(wrapper.find('[role="alert"]').text()).toContain('Batas 3 pinjaman aktif sudah tercapai.')
    })

    it('menampilkan pesan 409 dari server saat stok habis', async () => {
        api.post.mockRejectedValue({ response: { status: 409, data: { message: 'Stok buku habis.' } } })
        const wrapper = mount(BukuView)
        await flushPromises()

        await wrapper.find('button.pinjam').trigger('click')
        await flushPromises()

        expect(wrapper.find('[role="alert"]').text()).toContain('Stok buku habis.')
    })

    it('klik Kembalikan memanggil POST /peminjaman/{id}/kembali', async () => {
        siapkanGet({ pinjaman: [pinjamanAktif] })
        api.post.mockResolvedValue({ data: {} })
        const wrapper = mount(BukuView)
        await flushPromises()

        await wrapper.find('button.kembali').trigger('click')
        await flushPromises()

        expect(api.post).toHaveBeenCalledWith('/peminjaman/10/kembali')
        expect(wrapper.text()).toContain('berhasil dikembalikan')
    })

    it('pinjaman yang sudah dikembalikan tidak muncul di panel', async () => {
        siapkanGet({ pinjaman: [{ ...pinjamanAktif, dikembalikan_pada: '2026-11-30T08:00:00Z' }] })
        const wrapper = mount(BukuView)
        await flushPromises()

        expect(wrapper.text()).toContain('0/3 pinjaman aktif')
        expect(wrapper.text()).toContain('Belum ada pinjaman aktif.')
    })
})
