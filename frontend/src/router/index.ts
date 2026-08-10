import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'
import AppShell from '@/components/AppShell.vue'
import LoginView from '@/views/LoginView.vue'
import DashboardView from '@/views/DashboardView.vue'
import CustomerListView from '@/views/customers/CustomerListView.vue'
import CustomerFormView from '@/views/customers/CustomerFormView.vue'
import CustomerDetailView from '@/views/customers/CustomerDetailView.vue'
import EquipmentListView from '@/views/equipment/EquipmentListView.vue'
import EquipmentFormView from '@/views/equipment/EquipmentFormView.vue'
import OperatorListView from '@/views/operators/OperatorListView.vue'
import OperatorFormView from '@/views/operators/OperatorFormView.vue'
import HireJobListView from '@/views/hire-jobs/HireJobListView.vue'
import HireJobFormView from '@/views/hire-jobs/HireJobFormView.vue'
import HireJobDetailView from '@/views/hire-jobs/HireJobDetailView.vue'
import HomeView from '@/views/HomeView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { guest: true },
    },
    {
      path: '/health-check',
      name: 'health-check',
      component: HomeView,
      meta: { guest: true },
    },
    {
      path: '/',
      component: AppShell,
      meta: { requiresAuth: true },
      children: [
        { path: '', redirect: { name: 'dashboard' } },
        { path: 'dashboard', name: 'dashboard', component: DashboardView },
        { path: 'customers', name: 'customers', component: CustomerListView },
        { path: 'customers/new', name: 'customer-new', component: CustomerFormView },
        { path: 'customers/:id', name: 'customer-detail', component: CustomerDetailView },
        { path: 'customers/:id/edit', name: 'customer-edit', component: CustomerFormView },
        { path: 'equipment', name: 'equipment', component: EquipmentListView },
        { path: 'equipment/new', name: 'equipment-new', component: EquipmentFormView },
        { path: 'equipment/:id/edit', name: 'equipment-edit', component: EquipmentFormView },
        { path: 'operators', name: 'operators', component: OperatorListView },
        { path: 'operators/new', name: 'operator-new', component: OperatorFormView },
        { path: 'operators/:id/edit', name: 'operator-edit', component: OperatorFormView },
        { path: 'hire-jobs', name: 'hire-jobs', component: HireJobListView },
        { path: 'hire-jobs/new', name: 'hire-job-new', component: HireJobFormView },
        { path: 'hire-jobs/:id', name: 'hire-job-detail', component: HireJobDetailView },
        { path: 'hire-jobs/:id/edit', name: 'hire-job-edit', component: HireJobFormView },
      ],
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.initialize()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guest && auth.isAuthenticated && to.name === 'login') {
    return { name: 'dashboard' }
  }

  return true
})

export default router
