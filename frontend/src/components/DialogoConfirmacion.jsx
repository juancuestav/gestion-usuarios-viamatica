import { LoaderCircle } from 'lucide-react'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'

/**
 * Confirmación de una acción que no se puede deshacer desde la pantalla.
 */
export function DialogoConfirmacion({ abierto, titulo, descripcion, textoConfirmar, destructivo, procesando, onConfirmar, onCancelar }) {
  return (
    <AlertDialog open={abierto} onOpenChange={(valor) => !valor && !procesando && onCancelar()}>
      <AlertDialogContent>
        <AlertDialogHeader>
          <AlertDialogTitle>{titulo}</AlertDialogTitle>
          <AlertDialogDescription>{descripcion}</AlertDialogDescription>
        </AlertDialogHeader>
        <AlertDialogFooter>
          <AlertDialogCancel disabled={procesando}>Cancelar</AlertDialogCancel>
          <Button variant={destructivo ? 'destructive' : 'default'} onClick={onConfirmar} disabled={procesando}>
            {procesando && <LoaderCircle className="animate-spin" aria-hidden="true" />}
            {textoConfirmar}
          </Button>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  )
}
