import { useAuthStore } from '~/stores/auth'

export default defineNuxtRouteMiddleware((to, from) => {
    const authStore = useAuthStore()

    // Load from storage on first check
    if (!authStore.token) {
        authStore.loadFromStorage()
    }

    // Public routes that don't require auth
    const publicRoutes = ['/auth/login', '/auth/register']

    // If not authenticated and trying to access protected route
    if (!authStore.token && !publicRoutes.includes(to.path)) {
        return navigateTo('/auth/login')
    }

    // If authenticated and trying to access auth pages, redirect to dashboard
    if (authStore.token && publicRoutes.includes(to.path)) {
        return navigateTo('/')
    }
})
