import { defineStore } from 'pinia'

interface AuthUser {
    id: number
    name: string
    email: string
}

interface AuthState {
    user: AuthUser | null
    token: string | null
}

export const useAuthStore = defineStore('auth', {
    state: (): AuthState => ({
        user: null,
        token: null
    }),

    getters: {
        isAuthenticated: (state): boolean => !!state.token,
        userName: (state): string => state.user?.name || 'User'
    },

    actions: {
        async login(email: string, password: string): Promise<boolean> {
            const config = useRuntimeConfig()
            try {
                const response = await $fetch<{ user: AuthUser; token: string }>(`${config.public.apiBase}/auth/login`, {
                    method: 'POST',
                    body: { email, password }
                })

                if (response && response.token) {
                    this.user = response.user
                    this.token = response.token
                    this.saveToStorage()
                    return true
                }
                return false
            } catch (e) {
                console.error('Login error:', e)
                return false
            }
        },

        async register(name: string, email: string, password: string): Promise<boolean> {
            const config = useRuntimeConfig()
            try {
                const response = await $fetch(`${config.public.apiBase}/auth/register`, {
                    method: 'POST',
                    body: { name, email, password }
                })
                return !!response
            } catch (e) {
                console.error('Register error:', e)
                return false
            }
        },

        logout() {
            this.user = null
            this.token = null
            this.clearStorage()
            navigateTo('/auth/login')
        },

        // Persist to localStorage
        saveToStorage() {
            if (import.meta.client) {
                localStorage.setItem('auth_user', JSON.stringify(this.user))
                localStorage.setItem('auth_token', this.token || '')
            }
        },

        clearStorage() {
            if (import.meta.client) {
                localStorage.removeItem('auth_user')
                localStorage.removeItem('auth_token')
            }
        },

        loadFromStorage() {
            if (import.meta.client) {
                const user = localStorage.getItem('auth_user')
                const token = localStorage.getItem('auth_token')

                if (user && token) {
                    try {
                        this.user = JSON.parse(user)
                        this.token = token
                    } catch (e) {
                        this.clearStorage()
                    }
                }
            }
        }
    }
})
