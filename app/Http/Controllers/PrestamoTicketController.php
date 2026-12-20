<?php

namespace App\Http\Controllers;

use App\Models\Prestamo;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class PrestamoTicketController extends Controller
{
    public function show($id)
    {
        $prestamo = Prestamo::with('cliente', 'movimientos')->findOrFail($id);

        $responsable = User::find($prestamo->usuario_id);
        $responsableNombre = $responsable
            ? trim($responsable->name.' '.$responsable->last_name)
            : null;

        $valorReembolso = (float) $prestamo->total_adeudado;

        // Solo informativo para el PDF de retroventa: capital vigente + interés de TODO el plazo
        // del contrato (no solo lo causado a hoy, que es lo que se usa en el resto del sistema).
        // Si el plazo ya venció y se deben más meses, se muestran los realmente causados.
        if ($prestamo->modalidad === 'retroventa') {
            $mesesContrato = max((int) ($prestamo->plazo_meses ?: 4), $prestamo->meses_causados);
            $interesContrato = max(0, $prestamo->interes_mensual * $mesesContrato - (float) $prestamo->saldo_interes_favor);
            $valorReembolso = round((float) $prestamo->saldo_capital + $interesContrato, 2);
        }

        // Si ya se pagó algún mes de interés, el corte se movió hacia adelante: el
        // ticket deja de ser el contrato inicial y pasa a ser una prórroga.
        $ultimaProrroga = $prestamo->movimientos
            ->whereIn('tipo', ['pago_interes', 'mixto'])
            ->where('meses_cubiertos', '>', 0)
            ->sortByDesc('fecha')
            ->first();

        $imagenPrendaPath = null;
        if ($prestamo->imagen_prenda) {
            $ruta = Storage::disk('public')->path('prestamos/'.$prestamo->imagen_prenda);
            if (file_exists($ruta)) {
                $imagenPrendaPath = $ruta;
            }
        }

        $pdf = Pdf::loadView('pdf.prestamo-ticket', [
            'prestamo'           => $prestamo,
            'responsableNombre'  => $responsableNombre,
            'valorReembolso'     => $valorReembolso,
            'imagenPrendaPath'   => $imagenPrendaPath,
            'ultimaProrroga'     => $ultimaProrroga,
        ])->setPaper([0, 0, 226.77, $imagenPrendaPath ? 560 : 420], 'portrait'); // ~80mm, más alto si lleva foto

        return $pdf->stream('retroventa-'.($prestamo->num_contrato ?: $prestamo->id).'.pdf');
    }
}
