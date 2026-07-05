este proyecto sigue el patron tradicional MVC pero con pasos extras

funcionabilidad SI es de infraestructura (DB + Logica)

empezar por las migraciones -> modelo -> service -> controller -> formrequest -> vista 

este proyecto esta diseñado para que sea facil de mejorar y agregar features



vistas/
Los archivos se ubican en resources/views. Para registrar una nueva interfaz,
crea una carpeta propia e integra la vista utilizando la directiva extends hacia layouts/app

esto permite que el motor Blade construya la página a partir de la plantilla base que 
contiene el encabezado y la barra lateral. 

este diseño facilita la migración a frameworks de frontend modernos,
La seguridad esta garantizada mediante el middleware de login de Laravel, asegurando que todas las vistas cuenten con validaciones y saneamiento desde el backend para prevenir fraudes

formrequests/ Pendiente a futura implementacion (desacoplo del controller)

controllers/ 

php artisan:make controller {nombre del controller} 

recuerda seguir este esquema -> el controller orquesta , nada de logica de negocios
preferible llamar a servicios de otro caso de uso que otro controller.
implementar inyeccion de dependencias de los servicios mediante el metodo constructor para facilitar los testing en un futuro


services/ 

alojado en la raiz de app/services es una clase (ojo pon namespace App/services/{nombre de la carpeta a la funcion a la que pertenece ejemplo: reporte}  ) solo creas la carpeta y un archivo de la clase del servicio e implementas la logica de negocio -> aca no se inyecta las dependencias de otros servicios o otros controllers , esta clase solo ejecuta para lo que fue creado, si es para reportes entonces nomas regresa reportes



AVIZO

estoy usando el patron de eventos y listeners para el manejo del cambio de aceite del servicio de mantenimiento  App/Listeners , App/Events , esto lo hize como escalabilidad




EXPLICACION DE LA BD: 


Gestión de Materiales y Productostype_materials:
        id,
        name (unique),
        slug (unique),
        description,
        created_at,
        updated_at,
        deleted_at  

raw_materials:
        id,
        name,
        brand,
        volumen_unitario,
        unit_type,
        unidades,
        stock_total,
        type_material_id (FK),
        min_alert_unidades,
        created_at,
        updated_at,
        deleted_at  

products:
        id,
        name,
        specification,
        stock_bultos,
        created_at,
        updated_at  

Inventario y Movimientos

inventory_movements:
        id,
        type (enum),
        movable_type (morph),
        movable_id (morph),
        cantidad,
        volumen_unitario,
        destination_or_source,
        responsible_user,
        notes,
        movement_date,
        created_at,
        updated_at,
        deleted_at


Maquinaria y Mantenimiento

machines:
        id,
        name,
        model,
        brand,
        type,
        screw_diameter_mm,
        screw_ratio,
        maintenance_frequency_days,
        Oil_Change_frecuency_days,
        last_OilChange_at,
        last_maintenance_at,
        status (enum),
        created_at,
        updated_at,
        deleted_at  


machine_maintenances:
        id,
        machine_id (FK),
        maintenance_date,
        type,
        description,
        responsible,
        created_at,
        updated_at  


maintenance_raw_material:
        id,
        machine_maintenance_id (FK),
        raw_material_id (FK),
        cantidad_usada,
        created_at,
        updated_at  

Relaciones
:
        ClaveTypeMaterial -> hasMany -> RawMaterial
        RawMaterial / Product -> morphMany -> InventoryMovement
        Machine -> hasMany -> MachineMaintenance
        MachineMaintenance <-> belongsToMany <-> RawMaterial (vía maintenance_raw_material)  