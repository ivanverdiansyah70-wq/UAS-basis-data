let csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? ''
export async function api(resource, { method = 'GET', data, params = {} } = {}) {
  const url = new URL('api.php', location.href)
  url.search = new URLSearchParams({ resource, ...params })
  const options = { method, headers: { Accept: 'application/json' } }
  if (method !== 'GET') {
    options.headers['Content-Type'] = 'application/json'
    options.headers['X-CSRF-Token'] = csrf
    options.body = JSON.stringify(data ?? {})
  }
  const response = await fetch(url, options)
  let result
  try { result = await response.json() } catch { throw new Error('Layanan tidak mengirim respons yang valid.') }
  if (!response.ok || !result.success) throw new Error(result.error?.message ?? 'Permintaan gagal.')
  if (result.data?.csrf) csrf = result.data.csrf
  return result.data
}
