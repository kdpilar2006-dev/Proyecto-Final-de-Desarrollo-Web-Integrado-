<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Crea las 10 tablas del modelo entidad-relación del
 * Sistema de Facturación y Control de Inventarios.
 * Los nombres de tablas y columnas respetan el diagrama del proyecto.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Si las tablas ya se crearon importando database/sql/bd_facturacion.sql, no hacer nada.
        if (Schema::hasTable('tipo_de_documento')) {
            return;
        }

        Schema::create('tipo_de_documento', function (Blueprint $table) {
            $table->increments('id_tipo_documento');
            $table->string('Descripcion', 10);
        });

        Schema::create('ciudad', function (Blueprint $table) {
            $table->increments('Codigo_ciudad');
            $table->string('Nombre_ciudad', 30);
        });

        Schema::create('cliente', function (Blueprint $table) {
            $table->string('Documento', 15)->primary();
            $table->unsignedInteger('cod_tipo_documento');
            $table->string('Nombres', 30);
            $table->string('Apellidos', 30);
            $table->string('Direccion', 20)->nullable();
            $table->unsignedInteger('cod_ciudad');
            $table->string('Telefono', 20)->nullable();

            $table->foreign('cod_tipo_documento')->references('id_tipo_documento')->on('tipo_de_documento');
            $table->foreign('cod_ciudad')->references('Codigo_ciudad')->on('ciudad');
        });

        Schema::create('proveedor', function (Blueprint $table) {
            $table->string('No_documento', 20)->primary();
            $table->unsignedInteger('cod_tipo_documento');
            $table->string('Nombre', 20);
            $table->string('Apellido', 20);
            $table->string('Nombre_comercial', 20);
            $table->string('direccion', 20)->nullable();
            $table->unsignedInteger('cod_ciudad');
            $table->string('Telefono', 15)->nullable();

            $table->foreign('cod_tipo_documento')->references('id_tipo_documento')->on('tipo_de_documento');
            $table->foreign('cod_ciudad')->references('Codigo_ciudad')->on('ciudad');
        });

        Schema::create('tipo_articulo', function (Blueprint $table) {
            $table->increments('id_tipoarticulo');
            $table->string('descripcion_articulo', 30);
        });

        Schema::create('articulo', function (Blueprint $table) {
            $table->increments('id_articulo');
            $table->string('descripcion', 30);
            $table->integer('precio_venta');
            $table->integer('precio_costo');
            $table->integer('stock')->default(0);
            $table->unsignedInteger('cod_tipo_articulo');
            $table->string('cod_proveedor', 20);
            $table->string('fecha_ingreso', 15);

            $table->foreign('cod_tipo_articulo')->references('id_tipoarticulo')->on('tipo_articulo');
            $table->foreign('cod_proveedor')->references('No_documento')->on('proveedor');
        });

        Schema::create('forma_de_pago', function (Blueprint $table) {
            $table->increments('id_formapago');
            $table->string('Descripcion_formapago', 20);
        });

        Schema::create('factura', function (Blueprint $table) {
            $table->string('Nnm_factura', 20)->primary();
            $table->string('cod_cliente', 15);
            $table->string('Nombre_empleado', 30);
            $table->string('Fecha_facturacion', 15);
            $table->unsignedInteger('cod_formapago');
            $table->decimal('total_factura', 10, 0);
            $table->decimal('IVA', 10, 0);

            $table->foreign('cod_cliente')->references('Documento')->on('cliente');
            $table->foreign('cod_formapago')->references('id_formapago')->on('forma_de_pago');
        });

        Schema::create('detalle_factura', function (Blueprint $table) {
            $table->string('cod_factura', 20);
            $table->unsignedInteger('cod_articulo');
            $table->integer('cantidad');
            $table->decimal('total', 10, 0);

            $table->primary(['cod_factura', 'cod_articulo']);
            $table->foreign('cod_factura')->references('Nnm_factura')->on('factura');
            $table->foreign('cod_articulo')->references('id_articulo')->on('articulo');
        });

        Schema::create('devolucion', function (Blueprint $table) {
            $table->string('cod_detallefactura', 20);
            $table->unsignedInteger('cod_detallearticulo');
            $table->string('Motivo', 15);
            $table->string('Fecha_devolucion', 10);
            $table->integer('cantidad');

            $table->primary(['cod_detallefactura', 'cod_detallearticulo']);
            $table->foreign(['cod_detallefactura', 'cod_detallearticulo'])
                ->references(['cod_factura', 'cod_articulo'])
                ->on('detalle_factura');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devolucion');
        Schema::dropIfExists('detalle_factura');
        Schema::dropIfExists('factura');
        Schema::dropIfExists('forma_de_pago');
        Schema::dropIfExists('articulo');
        Schema::dropIfExists('tipo_articulo');
        Schema::dropIfExists('proveedor');
        Schema::dropIfExists('cliente');
        Schema::dropIfExists('ciudad');
        Schema::dropIfExists('tipo_de_documento');
    }
};
