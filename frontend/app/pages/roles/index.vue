<template>
  <UDashboardPage>
    <UDashboardPanel grow>
      <UDashboardNavbar title="Roles" badge="Permissions" />
      
      <UDashboardToolbar>
        <template #left>
        </template>
        <template #right>
          <UButton label="New Role" icon="i-lucide-plus" color="black" />
        </template>
      </UDashboardToolbar>

      <UDashboardPanelContent>
        <UCard>
          <template #header>
            <h3 class="text-base font-semibold leading-6 text-gray-900 dark:text-white">
              Access Roles
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
              Define roles and permissions for system users.
            </p>
          </template>
          
           <div class="text-center py-10 text-gray-500">
             Role Management feature is under construction.
             <br>
             Backend implementation pending.
          </div>
        </UCard>
      </UDashboardPanelContent>
    </UDashboardPanel>
  </UDashboardPage>
</template>
