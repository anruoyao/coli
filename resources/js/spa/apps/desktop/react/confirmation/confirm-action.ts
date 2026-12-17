import { createAlertDialogController } from '@glass/glass-dialog'

export type ConfirmationOptions = {
  title: string
  description?: string
  cancelLabel: string
  confirmLabel: string
  secondaryLabel?: string
  returnFocus?: HTMLElement | (() => HTMLElement | null | undefined) | null
}

type ConfirmationChoice = 'confirm' | 'secondary' | 'cancel'

export const confirmationController = createAlertDialogController<ConfirmationOptions, ConfirmationChoice>()

export async function confirmAction(options: ConfirmationOptions): Promise<ConfirmationChoice> {
  // Keep the open question attached to its original target on repeated presses.
  if (confirmationController.isOpen()) return 'cancel'

  const answer = await confirmationController.open({ payload: options })
  return answer?.returnValue ?? 'cancel'
}
