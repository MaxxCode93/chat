
var staff = {
    data:[],
};

var myoper = {
    thumb:"default.png",
    opn:"admin",
    id:1,
};

function ver_mi_staff(){
	cmd.add({
            act: 'mi_staff'
        },1);
        $('.list-staff').html('<div id="loader" name="loader" class="loader mt10 mb10"></div>');
	}
	
function clear_lis_staff() {
		var maxf = '';
		$(".list-staff").html(maxf);
} 

function clear_myoper_div() {
		var maxf = '';
		$("#my_oper").html(maxf);
} 

function lista_staff(total,w) {
	clear_lis_staff();
	clear_myoper_div();
	if(w==0){
	     var sms = '<div class="data-container item-result"><div style="text-align: center"><i class="icofont-exclamation-circle"></i> '+ soy +', para ver todos los Sub-Staff utiliza el Panel Admin.</div></div>';
	     $(".loader").html(0).addClass("hidden");
		 $(".list-staff").append(sms); 
		 $("#tstaff").html("Staff del Sitio");
		 $('#list_staff').modal('show');
	}else if(total==0){
	     var sms = '<div class="data-container item-result"><div style="text-align: center"><i class="icofont-user"></i> Sin miembros en el staff</div></div>';
	     $(".loader").html(0).addClass("hidden");
		 $(".list-staff").append(sms); 
		 $("#tstaff").html("Tu Staff");
		 $('#list_staff').modal('show');
	}else{
		if(total>=1 && myoper.id!=yo){
			var t = 'src?id=0/'+myoper.thumb;
			var pt0 = '<div id="oper_'+myoper.id+'" class="f-container data-container item-result">';
                 pt0+='<a>';
            pt0+='<img class="data-avatar" src="'+t+'">';
        pt0+='</a>';
        pt0+='<div class="data-content">';
            pt0+='<div class="pull-right">';
            if(myoper.id!=yo){
            pt0+='<button class="btn btn-default btn-md" data-dismiss="modal" data-toggle="modal" href="#sms_u_d" onclick="dejar_sms_data(\''+myoper.opn+'\',\''+myoper.thumb+'\');">';
                    pt0+='Mensaje';
                pt0+='</button>'; }       
            pt0+='</div>';
            pt0+='<div>';
                pt0+='<span class="name">';
                    pt0+='<span class="stt15">'+myoper.opn+'</span>';  
           pt0+='<br><small style="font-weight:normal;">Estatus: Jefe del Sub-Staff y <grupo class="stt15">Admin</grupo></small>';  
                pt0+='</span>';
            pt0+='</div>';
        pt0+='</div>';
    pt0+='</div>';
    $('#my_oper').append(pt0);  
			}
    for (var pt in staff.data){
     var user = staff.data[pt];  
     var nick = (user.staff_id==yo)?'Tu':user.staff_nick;
     var l = 'src?id=0/'+user.staff_thumb;  
     var grupo = groups[user.staff_rango];
     var pt = '<div id="staff_'+user.staff_id+'" class="f-container data-container item-result">';
                 pt+='<a>';
            pt+='<img class="data-avatar" src="'+l+'">';
        pt+='</a>';
        pt+='<div class="data-content">';
            pt+='<div class="pull-right">';
            if(user.staff_id!=yo){
            pt+='<button class="btn btn-default btn-md" data-dismiss="modal" data-toggle="modal" href="#sms_u_d" onclick="dejar_sms_data(\''+nick+'\',\''+user.staff_thumb+'\');">';
                    pt+='Mensaje';
                pt+='</button>'; }       
            pt+='</div>';
            pt+='<div>';
                pt+='<span class="name">';
                    pt+='<span class="stt'+user.staff_rango+'">'+nick+'</span>';                
                pt+='<br><small style="font-weight:normal;">Estatus: <grupo class="stt'+user.staff_rango+'">'+ grupo +'</grupo></small>';    
                pt+='</span>';
            pt+='</div>';
        pt+='</div>';
    pt+='</div>';
    $(".loader").html(0).addClass("hidden");
    $('.list-staff').append(pt); 
    $("#tstaff").html("Tu Staff");
    $('#list_staff').modal('show');
    }
  }
}

function alert_priv(a,r,op) {
    switch(a) {
        case 'staff_full':
        alertify.warning('Solo puedes tener un '+r);
        break;
        case 'staff_taken':
        alertify.warning('Este usuario pertenece al staff de '+op);
        break;      
    }
}

