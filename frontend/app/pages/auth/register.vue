<template>
  <div class="flex items-center justify-center min-h-screen bg-gray-100">
    <div class="w-full max-w-md p-8 space-y-6 bg-white rounded shadow-md">
      <h2 class="text-2xl font-bold text-center">Register</h2>
      <form @submit.prevent="handleRegister" class="space-y-4">
        <div>
           <label class="block mb-1 text-sm font-medium">Name</label>
           <UInput v-model="name" required />
        </div>
        <div>
          <label class="block mb-1 text-sm font-medium">Email</label>
          <UInput v-model="email" type="email" required />
        </div>
        <div>
          <label class="block mb-1 text-sm font-medium">Password</label>
          <UInput v-model="password" type="password" required />
        </div>
        <UButton type="submit" block :loading="loading">Register</UButton>
      </form>
       <p class="text-center text-sm">
        Already have an account? <NuxtLink to="/auth/login" class="text-blue-500 hover:underline">Login</NuxtLink>
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '~/stores/auth'

const name = ref('')
const email = ref('')
const password = ref('')
const loading = ref(false)
const authStore = useAuthStore()
const router = useRouter()

const handleRegister = async () => {
  loading.value = true
  const success = await authStore.register(name.value, email.value, password.value)
  loading.value = false
  
  if (success) {
    alert('Registration Successful! Please login.')
    router.push('/auth/login')
  } else {
    alert('Registration Failed')
  }
}
</script>
