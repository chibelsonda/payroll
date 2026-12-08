import fs from 'node:fs'
import path from 'node:path'
import { test, expect } from '@playwright/test'

const apiBaseUrl = process.env.VITE_API_BASE_URL ?? 'http://127.0.0.1:8000/api/v1'
const screenshotDirectory = path.resolve(process.cwd(), '../screenshots/ui')

const screens = [
  { name: 'owner-dashboard', path: '/owner' },
  { name: 'employees', path: '/owner/employees' },
  { name: 'payroll', path: '/owner/payroll' },
  { name: 'attendance', path: '/owner/attendance' },
  { name: 'reports', path: '/owner/reports' },
  { name: 'billing', path: '/owner/billing' },
  { name: 'billing-plans', path: '/owner/billing/plans' },
  { name: 'billing-payments', path: '/owner/billing/payments' },
  { name: 'activity-logs', path: '/owner/activity-logs' },
  { name: 'leave-requests', path: '/owner/leave-requests' },
  { name: 'invitations', path: '/owner/invitations' },
  { name: 'shifts', path: '/owner/shifts' },
  { name: 'holidays', path: '/owner/holidays' },
  { name: 'attendance-review', path: '/owner/attendance-review' },
  { name: 'attendance-settings', path: '/owner/settings/attendance' },
  { name: 'profile', path: '/owner/profile' },
]

test('capture seeded owner screens', async ({ page, request }) => {
  test.setTimeout(180_000)
  fs.mkdirSync(screenshotDirectory, { recursive: true })

  const loginResponse = await request.post(`${apiBaseUrl}/auth/login`, {
    headers: { Accept: 'application/json' },
    data: { email: 'admin@example.com', password: 'password' },
  })
  expect(loginResponse.ok()).toBeTruthy()

  const loginPayload = await loginResponse.json()
  const token = loginPayload?.data?.token as string | undefined
  expect(token).toBeTruthy()

  const companiesResponse = await request.get(`${apiBaseUrl}/companies`, {
    headers: {
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    },
  })
  expect(companiesResponse.ok()).toBeTruthy()

  const companiesPayload = await companiesResponse.json()
  const companyUuid = companiesPayload?.data?.[0]?.uuid as string | undefined
  expect(companyUuid).toBeTruthy()

  await page.addInitScript(
    ({ authToken, activeCompanyUuid }) => {
      window.sessionStorage.setItem('payroll_api_token', authToken)
      window.localStorage.setItem('active_company_uuid', activeCompanyUuid)
    },
    { authToken: token, activeCompanyUuid: companyUuid },
  )

  const failures: Array<{ screen: string; url: string; error: string }> = []

  for (const screen of screens) {
    await page.goto(screen.path, { waitUntil: 'domcontentloaded' })
    await page.waitForLoadState('networkidle', { timeout: 15_000 }).catch(() => undefined)
    await page.waitForTimeout(1_500)

    const bodyText = await page.locator('body').innerText()
    if (bodyText.includes('Page Not Found') || bodyText.includes('Internal Server Error')) {
      failures.push({ screen: screen.name, url: page.url(), error: bodyText.slice(0, 500) })
    }

    await page.screenshot({
      path: path.join(screenshotDirectory, `${screen.name}.png`),
      fullPage: true,
    })
  }

  fs.writeFileSync(
    path.join(screenshotDirectory, 'manifest.json'),
    JSON.stringify(
      {
        capturedAt: new Date().toISOString(),
        account: 'admin@example.com',
        companyUuid,
        screens,
        failures,
      },
      null,
      2,
    ) + '\n',
  )

  expect(failures, JSON.stringify(failures, null, 2)).toEqual([])
})

test('capture public auth screens', async ({ page }) => {
  fs.mkdirSync(screenshotDirectory, { recursive: true })

  const screens = [
    { name: 'login', path: '/login' },
    { name: 'register', path: '/register' },
    { name: 'forgot-password', path: '/forgot-password' },
    { name: 'verify-email-notice', path: '/verify-email-notice' },
  ]

  for (const screen of screens) {
    await page.goto(screen.path, { waitUntil: 'domcontentloaded' })
    await page.waitForTimeout(500)
    await expect(page.locator('body')).not.toContainText('Page Not Found')
    await expect(page.locator('body')).not.toContainText('Internal Server Error')
    await page.screenshot({
      path: path.join(screenshotDirectory, `${screen.name}.png`),
      fullPage: true,
    })
  }
})
