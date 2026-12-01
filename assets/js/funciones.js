function insert_sname(name, info) {
    // start() envía la configuración como datos, para no romper el protocolo
    // si el nombre contiene «|» y para no interpretar HTML del panel.
    if (typeof stats !== 'undefined' && typeof stats.site_name === 'string') {
        name = stats.site_name || 'CyberOne';
        info = stats.site_info || '';
    }
    name = name || 'CyberOne';
    info = info || '';
    $('.site-name').text(info ? name + ' - ' + info : name);
    $('.site, .xc-site-name').text(name);
    if (typeof app_title !== 'undefined') app_title = name;
}
    
/* new sms */
var mensaje = {
    user:[],
};

function versms(){
	cmd.add({
            act: 'viewsms'
        },1);
       $('.mensajes').html('<div id="loader" name="loader" class="loader mt10 mb10"></div>'); 
	}
	
function viewsms(total,visto) { 
	if(total==0){
	     var sms = '<li style="padding-bottom: 10px;padding-top: 10px;"><div style="text-align: center"><i class="icofont-ui-messaging"></i> No hay Mensajes</div></li>';
	     $(".loader").html(0).addClass("hidden");
		 $(".mensajes").append(sms); 
	}else{
        for (var pt in mensaje.user){
        	var pre ="stt";
            var user = mensaje.user[pt];   
            var sms = '<li class="info-sms" onclick="delsms('+user.id+');" class="item-sms" time="' + user.id + '"><img class="img-circle" src="src?id=0/' + user.thumb + '" width="44" height="42"><div class="info-sms"><span><nick class="' + pre + user.us_group +'">' + user.de + ' </nick><time> ' + user.date + '</time></span><p>' + user.message + '</p></div></li>';     
		    $(".loader").html(0).addClass("hidden");
		if(visto==0){
			$(".count-sms").html();
			$(".mensajes").append(sms);
			}else{
			        $(".count-sms").html(visto);
			        $(".mensajes").append(sms);
			        $(".count-sms").removeClass("hidden");
}}}   
}
	
function delsms(id){
	clear_sms();
	$('.mensajes').html('<div id="loader" name="loader" class="loader mt10 mb10"></div>');
	cmd.add({act: 'del_sms', id:id},1);
	}
    
function show_sms() {
	$(".count-sms").html(0).addClass("hidden");
	cmd.add({
            act: 'seeall'
        },1);
}

function clear_sms() {
		var maxsms = '';
		$(".mensajes").html(maxsms);
        $(".count-sms").html(0).addClass("hidden");
}

/* Envio de mensaje */

var usuarios = {
    datos:[],
};

function show_send_mess() {
	cmd.add({
            act: 'send_sms'
        },1);
	}
	
function get_us_mess() {
	       $("#us_to_sms").html(""), $("#submit_sms").val(""), $("#submit_sms").prop("disabled", !1), $("#submit_sms").data("text") && $("#submit_sms").html($("#submit_sms").data("text"));
	 var opt = '<option disabled="" value="0" selected="">Seleccionar Amigo</option>';
	 for (var pt in usuarios.datos){
            var user = usuarios.datos[pt];  
            opt += '<option value="' + user.para + '">' + user.para + "</option>";
}
	        $("#us_to_sms").append(opt);
}

function dejar_sms_data(us,foto){
     var thumb = 'src?id=2/'+foto;    
        $('#user_to_sms_d_foto').attr('src',thumb);
        $('#us_to_sms_d').attr('value',us);
        $('#user_to_sms_d_nick').html(us);
}

	 /* new amigos */
var sol_amigos = {
    friends:[],
};

function ver_sol_amigos(){
	cmd.add({
            act: 'ver_sol_amigos'
        },1);      
        $('.sol-amigos').html('<div id="loader_f" class="loader_f mt10 mb10"></div>');
	}
	
function clear_sol_amigos() {
		var maxsami = '';
		$(".sol-amigos").html(maxsami);
} 

function lista_sol_amigos(total) { 
	clear_sol_amigos();
	if(total==0){
	     var smsa = '<li id="sin_solicitudes" style="padding-bottom: 10px;padding-top: 10px;"><div style="text-align: center"><i class="icofont-plus"></i> No hay Solicitudes</div></li>';  
                 $(".loader_f").html(0).addClass("hidden");          
	             $(".count-sol-amigos").html(total);
			     $(".count-sol-amigos").addClass("hidden");
		         $(".sol-amigos").append(smsa);               
	}else{
        for (var pt in sol_amigos.friends){
            var user = sol_amigos.friends[pt];   
            var smsaa = '<li class="item-sms" id="sol_' + user.id_f + '"><img class="img-circle" src="src?id=0/'+user.thumb_de+'" width="44" height="42"><div class="info-sol-amigos"><span><nick class="stt'+user.us_group+'">' + user.de + ' </nick><time> ' + user.date + '</time></span><p>Quiere ser tu amigo(a) <a class="pull-right label label-success" onclick="acept_a('+user.id_f+',\''+user.de+'\',\''+user.thumb_de+'\');"> Aceptar</a><a class="pull-right label"><i  class="icofont-bubble-left"></i><i  class="icofont-bubble-right"></i></a><a class="pull-right label label-danger" onclick="decline_a('+user.id_f+',\''+user.de+'\');"> Cancelar</a></p></div></li>';  
                     $(".loader_f").html(0).addClass("hidden");
			         $(".count-sol-amigos").html(total);
			         $(".count-sol-amigos").removeClass("hidden");
			         $('#sin_solicitudes').hide();
			         $(".sol-amigos").append(smsaa);             
}}   
}

function decline_a(id_f,nick){
	cmd.add({act:'decline_a',id:id_f, nick:nick},1);
	var maxsmss = '';
		$(".sol-amigos").html(maxsmss);
		$('.sol-amigos').html('<div id="loader_f" class="loader_f mt10 mb10"></div>');
	}
	
function acept_a(id_f,de,foto_de){
	cmd.add({act:'acept_a',id:id_f,d:de,f_de:foto_de, time: hora()},1);
	var maxsmss = '';
		$(".sol-amigos").html(maxsmss);
		$('.sol-amigos').html('<div id="loader_f" class="loader_f mt10 mb10"></div>');
	}

var amigo = {
    data:[],
};

function ver_amigos(user){
	cmd.add({
            act: 'amigos', user:user
        },1);
        $('.list-amigos').html('<div id="loader" name="loader" class="loader mt10 mb10"></div>');
        $('#list_amigos').modal('show');
	}
	
function ver_mis_amigos(){
	cmd.add({
            act: 'mis_amigos'
        },1);
        $('.list-amigos').html('<div id="loader" name="loader" class="loader mt10 mb10"></div>');
	}
	
function clear_lis_amigos() {
		var maxf = '';
		$(".list-amigos").html(maxf);
} 
 
function lista_amigos(total,m,usr) {
	clear_lis_amigos();
	var nf ="";
	if(m==1) {
      nf="No tiene amigos";
      $("#title_amigos").html('Amigos de '+usr);
         }else{
              nf="No tienes amigos";
              $("#title_amigos").html("Tus amigos");
              }
	if(total==0){
	     var sms = '<div class="data-container item-result"><div style="text-align: center"><i class="icofont-user"></i>'+nf+'</div></div>';
	     $(".loader").html(0).addClass("hidden");
		 $(".list-amigos").append(sms); 
	}else{
    for (var pt in amigo.data){
            var user = amigo.data[pt];  
            var mi ="";
            if(user.para==soy) mi="Tu";
               else mi=user.para;
    var l = 'src?id=0/'+user.thumb_para;  
var pt = '<div id="ami_'+user.id_f+'" class="f-container data-container item-result">';
        pt+='<a>';
            pt+='<img class="data-avatar" src="'+l+'">';
        pt+='</a>';
        pt+='<div class="data-content">';
            pt+='<div class="pull-right">';
            if(user.para!=soy){
            pt+='<button class="btn btn-default btn-md" data-dismiss="modal" data-toggle="modal" href="#sms_u_d" onclick="dejar_sms_data(\''+user.para+'\',\''+user.thumb_para+'\');">';
                    pt+='Mensaje';
                pt+='</button>'; }
                if(m==0){
                pt+='<button class="btn btn-default btn-md" onclick="del_amigo(\''+user.id_f+'\',\''+user.para+'\',1);">';
                    pt+='Eliminar';
                pt+='</button>'; }
 				
            pt+='</div>';
            pt+='<div>';
                pt+='<span class="name">';
                    pt+='<span class="stt1">'+mi+'</span>';
                    pt+='<br><small style="font-weight:normal;">Amigos desde: '+ user.date +'</small>';
                pt+='</span>';
            pt+='</div>';
        pt+='</div>';
    pt+='</div>';
    $(".loader").html(0).addClass("hidden");
    $('.list-amigos').append(pt);  
    }
  }
}

function del_amigo(id_f,usnick,confirm) {
	if(confirm==1){
        cmd.add({act:'del_amigo', id_f:id_f,usnick:usnick},1);
        }else {
        	cmd.add({act:'del_amigo', usnick:usnick, m:1},1);
        }       
}

var chk_s = [];

function chk_sol_a(nick) {
        cmd.add({act:'chk_sol_a', yo: nick},1);
}

function chk_frd(user){
	for (frd in chk_s){    
      if(chk_s[frd]==user && user!=soy){
              $('#btn_adda').addClass('hidden');
              $('#btn_cancela').removeClass('hidden');
              } 
            }
}

var m_ami = [];

function chk_m_ami(nick) {
        cmd.add({act:'frds'},1);
}

function chk_ami(user){
	for (frd in m_ami){    
      if(m_ami[frd]==user && user!=soy){
              $('#btn_adda').addClass('hidden');
              $('#btn_cancela').addClass('hidden');
              } 
            }
}
 
function alertas(a,id_f,id,mess) {
    switch(a) {
        case 'smsdelok':
        alertify.success('Mensaje eliminado!');
        break;
        case 'smsdelerror':
        alertify.warning('Este mensaje es del sistema, no se puede eliminar!');
        break;
        case 'sendsmsok':
	    alertify.success('Mensaje enviado correctamente!');
	    $('#submit_sms').prop('disabled',false).html('Enviar');
	    $('#sms_u').modal('hide');
	    $('#submit_sms_d').prop('disabled',false).html('Enviar');
	    $('#sms_u_d').modal('hide');
        break;
		case 'acept_a_ok':
	    alertify.success('Ahora es tu amigo(a)!');
	    m_ami.push(id);
        break;
		case 'del_a_ok':
        alertify.success('Amigo eliminado!');
        var i = m_ami.indexOf(id);
        if (i !== -1) m_ami.splice(i, 1);         
	    $('#ami_'+id_f).remove();
	    $('#btn_adda').removeClass('hidden');
	    var divs = $(".f-container").length;
	    if(divs == 0){
		var sms = '<div class="data-container item-result"><div style="text-align: center"><i class="icofont-user"></i> No tienes amigos</div></div>';
	     $(".loader").html(0).addClass("hidden");
		 $(".list-amigos").append(sms);
		}
        break;
		case 'error_a_add1':
        alertify.warning('Ya le enviaste una solicitud a este usuario!');
        $('#btn_adda').addClass('hidden');
        $('#btn_cancela').removeClass('hidden');
        $('#btn_adda').prop('disabled',false).html('<i class="icofont-plus-circle"></i> Agregar Amigo');
        break;
        case 'error_a_add2':
	    alertify.warning('Este usuario ya te envio una solicitud, aceptala.'+id);
	    var i = chk_s.indexOf(id);
        if (i !== -1) chk_s.splice(i, 1);
	   $('#btn_adda').prop('disabled',false).html('<i class="icofont-plus-circle"></i> Agregar Amigo');
        break;
		case 'error_a_add3':
        alertify.warning('Ya eres amigo(a) de este usuario!');
        $('#btn_adda').addClass('hidden');
        $('#btn_adda').prop('disabled',false).html('<i class="icofont-plus-circle"></i> Agregar Amigo');
        break;
		case 'add_amigo_ok':
        alertify.success('Solicitud enviada, debes esperar a que el usuario acepte!');
        $('#btn_adda').addClass('hidden');
        $('#btn_cancela').removeClass('hidden');
        $('#btn_adda').prop('disabled',false).html('<i class="icofont-plus-circle"></i> Agregar Amigo');
        break;  
        case 'cancel_a_r':
        alertify.warning('Solicitud cancelada!');
        $('#btn_cancela').addClass('hidden');
        $('#btn_adda').removeClass('hidden');
        $('#btn_cancela').prop('disabled',false).html('<i class="icofont-ban"></i> Cancelar Solicitud');
        break;   
        case 'sin_amigos':
        var sms = '<li><div style="text-align: center"><i class="icofont-user"></i> No tienes amigos</div></li>';
		 $(".list-amigos").append(sms);
        break;
        case 'youtube_url':       
        alertify.error('Esto no es una direccion valida!');
        $('#texturl').val('');
        break;   
        case 'error_unk':
        $('#btn_adda').hide();
        alertify.error('Error procesando!');
        break;   
        case 'error_nopv':     
        alertify.error('Privilegios insuficientes!');
        break;   
        case 'adm_del_f_ok':
        alertify.success('Foto de perfil eliminada, expulse al usuario!');
        var w = $('div.user[user-id="'+id+'"]').attr('data').split('\|');
        w[4]='default.png';
        online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12]);
        break; 
        case 'op_mess':
	alertify.success('SMS: '+mess);
	break;
	case 'chk_email':
        alertify.success('Se te ha enviado un enlace de confirmacion a tu actual email, revisa tu bandeja de recibidos.');
        break;
        case 'err_email_inuse':
        var _submit=$('.form_changedata').find('button[type="submit"]');
        _submit.html(_submit.data('text')).attr('disabled',false);
        alertify.error('Este email ya esta en uso!');
        break;
    }
}
