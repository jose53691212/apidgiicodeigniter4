<?php

namespace DgiiEcf\Networking;

/**
 * Endpoints de la API de DGII
 */
enum Endpoints: string
{
    case SEED = 'Autenticacion/api/Autenticacion/Semilla';
    case VALIDATE_SEED = 'autenticacion/api/Autenticacion/ValidarSemilla';
    case SEND_INVOICE = 'recepcion/api/FacturasElectronicas';
    case SEND_SUMMARY = 'recepcionfc/api/recepcion/ecf';
    case INQUIRY_INVOICE_SUMMARY = '/consultarfce/api/Consultas/Consulta';
    case COMMERCIAL_APPROVAL = 'aprobacionComercial/api/AprobacionComercial';
    case TRACK_RESULT_STATUS = 'consultaresultado/api/Consultas/Estado';
    case INQUIRY_STATUS = 'consultaestado/api/Consultas/Estado';
    case ALL_TRACKING_ECF = 'ConsultaTrackIds/api/TrackIds/Consulta';
    case DIRECTORY_PROD = 'consultadirectorio/api/consultas/obtenerdirectorioporrnc';
    case DIRECTORY_TEST_CERT = 'consultadirectorio/api/consultas/listado';
    case VOID = 'anulacionrangos/api/operaciones/anularrango';
    case SERVICE_STATUS = 'api/estatusservicios/obtenerestatus';
    case SERVICE_MAINTENANCE = 'api/estatusservicios/obtenerventanasmantenimiento';
    case SERVICE_VERIFICATION = 'api/estatusservicios/verificarestado';
}

/**
 * Endpoints para comunicación Emisor-Receptor
 */
enum EndpointsSenderReceiver: string
{
    case SEED = 'fe/autenticacion/api/semilla';
    case VALIDATE_SEED = 'fe/autenticacion/api/validacioncertificado';
    case SEND_INVOICE = 'fe/recepcion/api/ecf';
    case SEND_COMMERCIAL_APPROVAL = 'fe/aprobacioncomercial/api/ecf';
}
