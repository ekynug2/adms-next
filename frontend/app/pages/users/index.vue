<template>
  <UDashboardPage>
    <UDashboardPanel grow>
      <UDashboardNavbar title="Users" badge="System Access" />
      
      <UDashboardToolbar>
        <template #left>
            <!-- Filter or Search could go here -->
        </template>
        <template #right>
          <UButton label="New User" icon="i-lucide-plus" color="black" />
        </template>
      </UDashboardToolbar>

      <UDashboardPanelContent>
        <UCard>
          <template #header>
            <h3 class="text-base font-semibold leading-6 text-gray-900 dark:text-white">
              System Users
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
              Manage system administrators and their access.
            </p>
          </template>

          <div class="text-center py-10 text-gray-500">
             User Management feature is under construction.
             <br>
             Backend implementation pending.
          </div>
        </UCard>
      </UDashboardPanelContent>
    </UDashboardPanel>
  </UDashboardPage>
</template>
