import * as React from "react"
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"
import { Button } from "@/components/ui/button"
import { AlertTriangle, CheckCircle2 } from "lucide-react"

interface DoubleConfirmationDialogProps {
  open: boolean
  onOpenChange: (open: boolean) => void
  title: string
  description: string
  consequence?: string
  confirmText?: string
  cancelText?: string
  variant?: "destructive" | "default" | "tactile"
  isLoading?: boolean
  onConfirm: () => void
}

export function DoubleConfirmationDialog({
  open,
  onOpenChange,
  title,
  description,
  consequence,
  confirmText = "Ya, Lanjutkan",
  cancelText = "Batal",
  variant = "destructive",
  isLoading = false,
  onConfirm,
}: DoubleConfirmationDialogProps) {
  const [confirmedRisk, setConfirmedRisk] = React.useState(false)

  React.useEffect(() => {
    if (!open) {
      setConfirmedRisk(false)
    }
  }, [open])

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md rounded-3xl p-6">
        <DialogHeader className="gap-2">
          <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-900 dark:bg-amber-950/80 dark:text-amber-300">
            <AlertTriangle className="h-6 w-6" />
          </div>
          <DialogTitle className="text-center font-display text-lg font-black text-foreground">
            {title}
          </DialogTitle>
          <DialogDescription className="text-center text-xs text-muted-foreground leading-relaxed">
            {description}
          </DialogDescription>
        </DialogHeader>

        {consequence && (
          <div className="rounded-2xl border border-amber-200/80 bg-amber-50/80 p-3.5 text-xs text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/40 dark:text-amber-200 space-y-1">
            <p className="font-extrabold flex items-center gap-1.5">
              <span>⚠️ Perhatian Konsekuensi Tindakan:</span>
            </p>
            <p className="text-[11px] leading-relaxed opacity-90">{consequence}</p>
          </div>
        )}

        <div className="pt-2">
          <label className="flex items-start gap-2.5 rounded-xl border border-border p-3 text-xs cursor-pointer hover:bg-muted/50 transition-colors">
            <input
              type="checkbox"
              checked={confirmedRisk}
              onChange={(e) => setConfirmedRisk(e.target.checked)}
              className="mt-0.5 rounded border-input text-primary focus:ring-ring"
            />
            <span className="font-semibold text-foreground select-none">
              Saya memahami konsekuensi ini dan yakin ingin melanjutkan tindakan ini.
            </span>
          </label>
        </div>

        <DialogFooter className="gap-2 sm:gap-0 pt-2">
          <Button
            type="button"
            variant="outline"
            size="default"
            onClick={() => onOpenChange(false)}
            disabled={isLoading}
            className="w-full sm:w-auto rounded-xl"
          >
            {cancelText}
          </Button>
          <Button
            type="button"
            variant={variant === "destructive" ? "destructive" : "tactile"}
            size="default"
            disabled={!confirmedRisk || isLoading}
            onClick={onConfirm}
            className="w-full sm:w-auto rounded-xl gap-1.5"
          >
            <CheckCircle2 className="w-4 h-4" />
            <span>{isLoading ? "Memproses..." : confirmText}</span>
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
