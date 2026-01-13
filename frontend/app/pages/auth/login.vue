<template>
  <div class="flex items-center justify-center min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
    <div class="w-full max-w-md p-8 space-y-8">
      <!-- Logo and Title -->
      <div class="text-center">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-primary rounded-2xl shadow-lg mb-4">
          <UIcon name="i-lucide-fingerprint" class="w-10 h-10 text-white" />
        </div>
        <h1 class="text-3xl font-bold text-white">ADMS</h1>
        <p class="text-slate-400 mt-2">Attendance Device Management System</p>
      </div>

      <!-- Login Form Card -->
      <UCard class="backdrop-blur-sm bg-white/10 border-0">
        <template #header>
          <h2 class="text-xl font-semibold text-center text-white">Welcome Back</h2>
          <p class="text-sm text-center text-slate-400 mt-1">Enter your credentials to sign in</p>
        </template>

        <form @submit.prevent="handleLogin" class="space-y-5">
          <UFormField label="Email" class="text-white">
            <UInput
              v-model="email"
              type="email"
              placeholder="name@company.com"
              icon="i-lucide-mail"
              required
              size="lg"
            />
          </UFormField>

          <UFormField label="Password" class="text-white">
            <UInput
              v-model="password"
              type="password"
              placeholder="••••••••"
              icon="i-lucide-lock"
              required
              size="lg"
            />
          </UFormField>

          <div class="flex items-center justify-between">
            <UCheckbox v-model="rememberMe" label="Remember me" class="text-slate-300" />
            <NuxtLink to="#" class="text-sm text-primary hover:underline">
              Forgot password?
            </NuxtLink>
          </div>

          <UButton
            type="submit"
            block
            size="lg"
            :loading="loading"
            :disabled="loading"
          >
            <UIcon v-if="!loading" name="i-lucide-log-in" class="mr-2" />
            {{ loading ? 'Signing in...' : 'Sign In' }}
          </UButton>
        </form>

        <template #footer>
          <p class="text-center text-sm text-slate-400">
            Don't have an account?
            <NuxtLink to="/auth/register" class="text-primary font-medium hover:underline">
              Create account
            </NuxtLink>
          </p>
        </template>
      </UCard>

      <!-- Footer -->
      <p class="text-center text-xs text-slate-500">
        © 2024 PT Merdeka. All rights reserved.
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '~/stores/auth'

definePageMeta({
  layout: false // Use no layout for login page
})

const email = ref('')
const password = ref('')
const rememberMe = ref(false)
const loading = ref(false)

const authStore = useAuthStore()
const toast = useToast()

const handleLogin = async () => {
  loading.value = true
  try {
    const success = await authStore.login(email.value, password.value)
    
    if (success) {
      toast.add({
        title: 'Welcome back!',
        description: `Logged in as ${authStore.user?.name}`,
        color: 'success'
      })
      navigateTo('/')
    } else {
      toast.add({
        title: 'Login Failed',
        description: 'Invalid email or password. Please try again.',
        color: 'error'
      })
    }
  } catch (error) {
    toast.add({
      title: 'Error',
      description: 'An error occurred. Please try again later.',
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}
</script>
