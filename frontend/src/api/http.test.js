// import { describe, it, expect } from 'vitest'
// import { pesanError } from './http'
import { afterEach, describe, it, expect, vi } from 'vitest'
import { http, addFavorite, removeFavorite, pesanError } from './http'

describe('pesanError', () => {
  it('menggabungkan pesan validasi 422 dari Laravel', () => {
    const err = {
      response: {
        data: {
          errors: {
            title: ['Judul wajib diisi.'],
            year: ['Tahun tidak valid.'],
          },
        },
      },
    }
    expect(pesanError(err)).toBe('Judul wajib diisi. Tahun tidak valid.')
  })

  it('memakai message dari respons jika tidak ada errors', () => {
    expect(pesanError({ response: { data: { message: 'Email atau password salah.' } } })).toBe(
      'Email atau password salah.',
    )
  })

  it('jatuh ke err.message jika tidak ada respons (mis. jaringan mati)', () => {
    expect(pesanError({ message: 'Network Error' })).toBe('Network Error')
  })
})

describe('favorit', () => {
  afterEach(() => vi.restoreAllMocks())

  it('addFavorite mengirim POST /films/{id}/favorite', async () => {
    const post = vi.spyOn(http, 'post').mockResolvedValue({ data: { message: 'ok' } })

    const hasil = await addFavorite(7)

    expect(post).toHaveBeenCalledWith('/films/7/favorite')
    expect(hasil).toEqual({ message: 'ok' })
  })

  it('removeFavorite mengirim DELETE /films/{id}/favorite', async () => {
    const del = vi.spyOn(http, 'delete').mockResolvedValue({ data: {} })

    await removeFavorite(7)

    expect(del).toHaveBeenCalledWith('/films/7/favorite')
  })

  it('addFavorite meneruskan error 422 agar bisa ditampilkan pesanError', async () => {
    const err = { response: { status: 422, data: { message: 'Maksimal 5 film favorit.' } } }
    vi.spyOn(http, 'post').mockRejectedValue(err)

    await expect(addFavorite(1)).rejects.toBe(err)
    expect(pesanError(err)).toBe('Maksimal 5 film favorit.')
  })
})
