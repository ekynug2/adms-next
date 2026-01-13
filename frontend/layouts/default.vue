<template>
  <div class="h-screen flex flex-col">
    <!-- Navbar -->
    <header class="bg-gray-800 text-white p-4 flex justify-between items-center shadow-md">
      <h1 class="text-xl font-bold">Admin Panel</h1>
      <div>
        <span v-if="authStore.user" class="mr-4">Hello, {{ authStore.user.name }}</span>
        <UButton v-if="authStore.token" color="red" variant="ghost" @click="authStore.logout">Logout</UButton>
      </div>
    </header>

    <div class="flex flex-1 overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 bg-gray-100 p-4 border-r hidden md:block">
            <nav class="space-y-2">
                <NuxtLink to="/" class="block p-2 rounded hover:bg-gray-200">Dashboard</NuxtLink>
                <NuxtLink to="/devices" class="block p-2 rounded hover:bg-gray-200">Devices</NuxtLink>
                <NuxtLink to="/employees" class="block p-2 rounded hover:bg-gray-200">Employees</NuxtLink>
                <NuxtLink to="/attendance" class="block p-2 rounded hover:bg-gray-200">Attendance</NuxtLink>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6 overflow-auto">
            <slot />
        </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useAuthStore } from '~/stores/auth'
const authStore = useAuthStore()
</script>
