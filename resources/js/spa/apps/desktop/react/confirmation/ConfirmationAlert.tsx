import { useState } from 'react'
import {
  GlassDialog, GlassDialogClose, GlassDialogContent, GlassDialogDescription,
  GlassDialogFooter, GlassDialogTitle,
} from '@glass/glass-dialog'
import { confirmationController, type ConfirmationOptions } from './confirm-action'

export function ConfirmationAlert() {
  const [question, setQuestion] = useState<ConfirmationOptions>()

  return (
    <GlassDialog alert controller={confirmationController} onPayloadChange={payload => setQuestion(payload as ConfirmationOptions)}>
      {question && (
        <GlassDialogContent finalFocus={question.returnFocus ?? undefined}>
          <GlassDialogTitle>{question.title}</GlassDialogTitle>
          {question.description && <GlassDialogDescription>{question.description}</GlassDialogDescription>}
          <GlassDialogFooter>
            <GlassDialogClose value="cancel">{question.cancelLabel}</GlassDialogClose>
            {question.secondaryLabel && (
              <GlassDialogClose variant="destructive" value="secondary">{question.secondaryLabel}</GlassDialogClose>
            )}
            <GlassDialogClose variant="solid" className="ios-glass-primary" value="confirm">{question.confirmLabel}</GlassDialogClose>
          </GlassDialogFooter>
        </GlassDialogContent>
      )}
    </GlassDialog>
  )
}
