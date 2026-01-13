import { createServerFn } from '@tanstack/react-start'
import { getCookie, setCookie } from '@tanstack/react-start/server'

const WORKSPACE_COOKIE_NAME = 'selected_workspace'
const WORKSPACE_COOKIE_MAX_AGE = 60 * 60 * 24 * 365 // 1 year

export const getLastSelectedWorkspace = createServerFn({
  method: 'GET',
}).handler(async () => {
  const workspaceId = getCookie(WORKSPACE_COOKIE_NAME)
  return workspaceId ? workspaceId : null
})

export const setLastSelectedWorkspace = createServerFn({
  method: 'POST',
})
  .inputValidator((workspaceId: string) => workspaceId)
  .handler(async ({ data: workspaceId }) => {
    setCookie(WORKSPACE_COOKIE_NAME, workspaceId.toString(), {
      maxAge: WORKSPACE_COOKIE_MAX_AGE,
      path: '/',
      httpOnly: true,
      secure: process.env.NODE_ENV === 'production',
      sameSite: 'lax',
    })
    return { success: true }
  })
