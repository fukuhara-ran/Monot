import { useForm } from '@inertiajs/react'
import { FormEvent } from 'react'
import { store as loginStore } from '@/routes/login'
import { register as registerUrl } from '@/routes'

export default function Login() {
  const { data, setData, post, processing, errors } = useForm({
    email: '',
    password: '',
  })

  function submit(event: FormEvent) {
    event.preventDefault()
    post(loginStore.url())
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-neutral-50 px-4">
      <form onSubmit={submit} className="w-full max-w-sm space-y-4 rounded-lg bg-white p-6 shadow-sm">
        <h1 className="text-lg font-semibold text-neutral-900">Log in</h1>

        <div>
          <label htmlFor="email" className="block text-sm text-neutral-700">Email</label>
          <input
            id="email"
            type="email"
            value={data.email}
            onChange={(e) => setData('email', e.target.value)}
            className="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
          />
          {errors.email && <p className="mt-1 text-xs text-red-600">{errors.email}</p>}
        </div>

        <div>
          <label htmlFor="password" className="block text-sm text-neutral-700">Password</label>
          <input
            id="password"
            type="password"
            value={data.password}
            onChange={(e) => setData('password', e.target.value)}
            className="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
          />
          {errors.password && <p className="mt-1 text-xs text-red-600">{errors.password}</p>}
        </div>

        <button
          type="submit"
          disabled={processing}
          className="w-full rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white disabled:opacity-50"
        >
          Log in
        </button>

        <p className="text-center text-sm text-neutral-600">
          No account yet?{' '}
          <a href={registerUrl.url()} className="text-blue-600">Register</a>
        </p>
      </form>
    </div>
  )
}
