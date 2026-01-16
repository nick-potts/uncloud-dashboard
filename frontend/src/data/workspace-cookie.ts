import { createServerFn } from '@tanstack/react-start'
import { getCookie, setCookie, deleteCookie } from '@tanstack/react-start/server'
import { QueryClient, queryOptions } from '@tanstack/react-query'

const COOKIE_NAME = 'selected_workspace'
const COOKIE_MAX_AGE = 60 * 60 * 24 * 365 // 1 year

// Server function for getting the selected workspace (httpOnly cookie)
const getSelectedWorkspace = createServerFn({
  method: 'GET',
}).handler(async () => {
  const workspaceId = getCookie(COOKIE_NAME)
  return workspaceId ?? undefined
})

// React Query options - caches server response
export const selectedWorkspaceQueryOptions = () =>
  queryOptions({
    queryKey: ['selectedWorkspace'],
    queryFn: () => getSelectedWorkspace(),
    staleTime: Infinity,
  })

// Internal server function for setting the cookie
const internalSetSelectedWorkspace = createServerFn({
  method: 'POST',
})
  .inputValidator((workspaceId: string | undefined) => workspaceId)
  .handler(async ({ data: workspaceId }) => {
    if (!workspaceId) {
      deleteCookie(COOKIE_NAME)
    } else {
      setCookie(COOKIE_NAME, workspaceId, {
        maxAge: COOKIE_MAX_AGE,
        path: '/',
        httpOnly: true,
        secure: process.env.NODE_ENV === 'production',
        sameSite: 'lax',
      })
    }
    return { success: true }
  })

// Wrapper that sets cookie and updates React Query cache
export async function setSelectedWorkspace(workspaceId: string | undefined, queryClient: QueryClient, callsite?: string) {
    const current = await queryClient.ensureQueryData(selectedWorkspaceQueryOptions());
    console.log(`[${callsite ?? 'unknown'}] updating selected workspace: ${current === workspaceId ? 'skip' : 'update'}`, workspaceId, 'current:', current)
    if (current === workspaceId) {
        return
    }

  await internalSetSelectedWorkspace({ data: workspaceId })
  queryClient.setQueryData(['selectedWorkspace'], workspaceId ?? null)
}