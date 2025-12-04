"""
Script para actualizar cuentas del CRM con datos de Nutreo
Mantiene todas las columnas del CRM, actualizando solo campos específicos
"""

import pandas as pd
from rapidfuzz import fuzz, process

print("="*70)
print("  ACTUALIZACIÓN DE CUENTAS CRM CON DATOS DE NUTREO")
print("="*70)

# ====== CARGAR DATOS ======
print("\n📂 Cargando archivos...")
df_clientes_nutreo = pd.read_excel('ListadoClientes.xlsx', sheet_name='Actualizar')
df_cuentas_crm = pd.read_excel('Cuentas (3).xlsx')

print(f"  ✓ Clientes Nutreo: {len(df_clientes_nutreo)} registros")
print(f"  ✓ Cuentas CRM: {len(df_cuentas_crm)} registros")
print(f"  ✓ Columnas en CRM: {len(df_cuentas_crm.columns)}")

# ====== FUNCIONES DE MATCHING ======
def normalizar_nombre(nombre):
    """Normaliza nombres de empresas para mejorar la comparación"""
    if pd.isna(nombre):
        return ""
    
    nombre = str(nombre).lower().strip()
    nombre = nombre.replace('.', '').replace(',', '').replace('-', ' ')
    nombre = nombre.replace('  ', ' ')
    
    # Abreviaturas comunes
    nombre = nombre.replace(' ltda', '').replace(' s.a.s', '').replace(' sas', '')
    nombre = nombre.replace(' s.a', '').replace(' sa', '').replace(' s a s', '')
    nombre = nombre.replace(' e.u', '').replace(' eu', '')
    nombre = nombre.replace(' &', ' y ').replace(' and ', ' y ')
    
    return nombre.strip()

def encontrar_mejor_match(nombre_buscar, lista_nombres, umbral=80):
    """Encuentra el mejor match para un nombre en una lista"""
    if not nombre_buscar or pd.isna(nombre_buscar):
        return None, 0
    
    nombre_normalizado = normalizar_nombre(nombre_buscar)
    lista_normalizada = [normalizar_nombre(n) for n in lista_nombres]
    
    resultado = process.extractOne(
        nombre_normalizado, 
        lista_normalizada, 
        scorer=fuzz.token_sort_ratio
    )
    
    if resultado and resultado[1] >= umbral:
        return resultado[2], resultado[1]
    
    return None, 0

# ====== CONFIGURACIÓN ======
COLUMNA_NOMBRE_NUTREO = 'Nombre de Cuenta'
COLUMNA_NOMBRE_CRM = 'Nombre'

# Mapeo de campos: 'columna_nutreo' -> 'columna_crm'
MAPEO_CAMPOS = {
    'Razón Social': 'Nombre',                          # Razón Social → Nombre
    ' NIT / Número identificación': 'nit empresa',      # NIT → nit empresa
    'N° identificación ERP': 'numero id erp',           # ID ERP → numero id erp
    'Correo electronico': 'Dirección(es) de Email',     # Email → Email
    'UEN - Unidad de negocio': 'unidad negocio uen'     # UEN → unidad negocio uen
}

UMBRAL_SIMILITUD = 80

print("\n📋 Campos que se actualizarán en el CRM:")
for campo_nutreo, campo_crm in MAPEO_CAMPOS.items():
    print(f"  • {campo_crm:<30} ← {campo_nutreo}")

# ====== PROCESO DE MATCHING Y ACTUALIZACIÓN ======
print("\n🔄 Procesando matching y actualización...")

resultados = []
matches_encontrados = 0
no_matches = 0

# Crear copia del dataframe de CRM para actualizar
df_crm_actualizado = df_cuentas_crm.copy()

for idx_nutreo, row_nutreo in df_clientes_nutreo.iterrows():
    nombre_nutreo = row_nutreo.get(COLUMNA_NOMBRE_NUTREO, '')
    
    # Buscar el mejor match en el CRM
    idx_match, score = encontrar_mejor_match(
        nombre_nutreo, 
        df_cuentas_crm[COLUMNA_NOMBRE_CRM].tolist(),
        umbral=UMBRAL_SIMILITUD
    )
    
    if idx_match is not None:
        matches_encontrados += 1
        nombre_crm = df_cuentas_crm.iloc[idx_match][COLUMNA_NOMBRE_CRM]
        idx_crm_real = df_cuentas_crm.index[idx_match]
        
        # Guardar información del match
        resultado = {
            'idx_nutreo': idx_nutreo,
            'idx_crm': idx_match,
            'nombre_nutreo': nombre_nutreo,
            'nombre_crm_original': nombre_crm,
            'score': score,
            'match': True
        }
        
        # Actualizar campos en el dataframe del CRM
        for campo_nutreo, campo_crm in MAPEO_CAMPOS.items():
            if campo_nutreo in row_nutreo.index:
                valor_nuevo = row_nutreo[campo_nutreo]
                # Convertir a string si es necesario para evitar problemas de tipo
                if pd.notna(valor_nuevo):
                    df_crm_actualizado.at[idx_crm_real, campo_crm] = valor_nuevo
                resultado[f'nuevo_{campo_crm}'] = valor_nuevo
        
        resultados.append(resultado)
    else:
        no_matches += 1
        resultados.append({
            'idx_nutreo': idx_nutreo,
            'idx_crm': None,
            'nombre_nutreo': nombre_nutreo,
            'nombre_crm_original': None,
            'score': 0,
            'match': False
        })

# Crear dataframe con resultados del matching
df_resultados = pd.DataFrame(resultados)
df_matches = df_resultados[df_resultados['match'] == True]
df_sin_match = df_resultados[df_resultados['match'] == False]

print(f"\n{'='*70}")
print("✅ PROCESO COMPLETADO")
print(f"{'='*70}")
print(f"  ✓ Matches encontrados: {matches_encontrados}")
print(f"  ✗ Sin match: {no_matches}")
print(f"  📊 Total procesados: {len(df_clientes_nutreo)}")
print(f"{'='*70}")

# ====== PREPARAR ARCHIVO PARA EXPORTAR ======
print("\n📦 Preparando archivo para importar...")

# Obtener solo las filas actualizadas
indices_actualizados = df_matches['idx_crm'].tolist()
# Usar iloc para acceder por posición
df_cuentas_para_importar = df_crm_actualizado.iloc[indices_actualizados].copy()

print(f"  - Registros: {len(df_cuentas_para_importar)}")
print(f"  - Columnas: {len(df_cuentas_para_importar.columns)}")

# ====== EXPORTAR ARCHIVOS ======
print("\n💾 Exportando archivos...")

# 1. Archivo principal para importar a SuiteCRM
df_cuentas_para_importar.to_excel('Cuentas_Actualizadas_Para_Importar_2.xlsx', index=False)
print("  ✓ Cuentas_Actualizadas_Para_Importar_2.xlsx")

# 2. Reporte de matching
df_resultados.to_excel('Reporte_Matching_Detallado.xlsx', index=False)
print("  ✓ Reporte_Matching_Detallado.xlsx")

# 3. Verificación de campos actualizados
columnas_verificar = ['Nombre', 'ID'] + [col for col in MAPEO_CAMPOS.values() if col in df_cuentas_para_importar.columns]
df_verificacion = df_cuentas_para_importar[columnas_verificar]
df_verificacion.to_excel('Verificacion_Campos_Actualizados.xlsx', index=False)
print("  ✓ Verificacion_Campos_Actualizados.xlsx")

# 4. Registros sin match
if len(df_sin_match) > 0:
    df_sin_match.to_excel('Revisar_Sin_Match.xlsx', index=False)
    print("  ✓ Revisar_Sin_Match.xlsx")

# ====== REPORTE FINAL ======
print(f"\n{'='*70}")
print("📊 RESUMEN FINAL")
print(f"{'='*70}")
print(f"\n📁 Archivo principal: Cuentas_Actualizadas_Para_Importar.xlsx")
print(f"   - {len(df_cuentas_para_importar)} registros")
print(f"   - {len(df_cuentas_para_importar.columns)} columnas (estructura completa del CRM)")
print(f"   - Listo para importar a SuiteCRM")

print(f"\n✅ Campos actualizados:")
for campo_crm in MAPEO_CAMPOS.values():
    print(f"   ✓ {campo_crm}")

# Estadísticas de matching
print(f"\n📈 Calidad del matching:")
print(f"   Score promedio: {df_matches['score'].mean():.2f}%")
print(f"   Score mínimo: {df_matches['score'].min():.2f}%")
print(f"   Score máximo: {df_matches['score'].max():.2f}%")

# Distribución
print(f"\n📊 Distribución:")
print(f"   🟢 Excelente (95-100%): {len(df_matches[df_matches['score'] >= 95])}")
print(f"   🟡 Muy bueno (90-94%): {len(df_matches[(df_matches['score'] >= 90) & (df_matches['score'] < 95)])}")
print(f"   🟠 Bueno (85-89%): {len(df_matches[(df_matches['score'] >= 85) & (df_matches['score'] < 90)])}")
print(f"   🔴 Revisar (80-84%): {len(df_matches[(df_matches['score'] >= 80) & (df_matches['score'] < 85)])}")

# Matches con score bajo
matches_revisar = df_matches[df_matches['score'] < 85]
if len(matches_revisar) > 0:
    print(f"\n⚠️  Matches con score bajo (revisar):")
    for idx, row in matches_revisar.head(10).iterrows():
        print(f"   [{row['score']:.1f}%] {row['nombre_nutreo']} → {row['nombre_crm_original']}")

# Registros sin match
if len(df_sin_match) > 0:
    print(f"\n❌ Registros sin match ({len(df_sin_match)}):")
    for idx, row in df_sin_match.iterrows():
        print(f"   - {row['nombre_nutreo']}")

print(f"\n{'='*70}")
print("✅ PROCESO FINALIZADO CON ÉXITO")
print(f"{'='*70}\n")
