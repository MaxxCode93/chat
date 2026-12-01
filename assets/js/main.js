
/* ------------------------------------------------------------------------
   CyberOne — base pública del sitio.
   La define index.php; si no está definida (por ejemplo en una vista
   antigua), se cae a la ruta relativa de siempre.
   ------------------------------------------------------------------------ */
var XC = window.XC || { base: '', url: function (p) { return (this.base + '/' + String(p).replace(/^\/+/, '')); } };

/*
 * CyberOne v4.1.1 Beta
 * Powered By CyberOne
 * Correo: ysuarezlora@gmail.com
 */

var start   = 0;
var yo      = 0;
var soy     = null;
var tabsel  = 0;
var prv     = 0;
var sess = uniqueid(16);
var nopv = null;
var sound = null;

var media = {
    fotos: 0,
    audio: 0,
    ytb: 0
};

var favicon = new Favico({
    animation:'none'
});

var favtotal = 0;

var navtype = {
    mo: "Mozilla",
    ie: "Internet Explorer",
    mz: "Firefox",
    op: "Opera",
    sa: "Safari",
    go: "Google Chrome",
    ns: "NetScape",
    ka: "K-Meleon",
    ep: "Epiphany",
    ic: "Iceweasel",
    ko: "Konqueror",
    av: "Avant",
    ls: "Lunascape",
    uk: "Desconocido"
};

$(document).ready(function() {
    if ($(window).width()>768) {
    	    $('#search-mobile-li').hide();
            $('#search-mobile-divider').hide();
    }
    cmd.add({
        act: 'start'
    },1);
    cmd.add({
            act: 'bwords'
        },1);
});

  /* Update some chat funtions */
var intervaloT;

function updateChat() {
  clear_sms();
  versms();
  clear_sol_amigos();
  ver_sol_amigos();
  chk_sol_a();
  chk_m_ami();
  intervaloT = setTimeout("updateChat()",20000); 
}

if ($(window).width()<768) {
            $('#staff-div').hide();
            $('#rank-div').hide();
            $('#site-footer').hide();
            $('#search-mobile-li').show();
            $('#search-mobile-divider').show();
}
        
 $(function() {
    document.ondragstart = function() { 
        return false;
    };

    document.oncontextmenu = function(e) {
        return false;
    };

    // 'unload' está bloqueado por Permissions Policy en los navegadores
    // modernos. 'pagehide' es el evento recomendado y funciona igual.
    window.addEventListener('pagehide', function() {
        if (start > 0) quit();
    });

    window.onload = function() {
        var elements = document.getElementsByClassName('typewrite');
        for (var i=0; i<elements.length; i++) {
            var toRotate = elements[i].getAttribute('data-type');
            var period = elements[i].getAttribute('data-period');
            if (toRotate) {
                new TxtType(elements[i], JSON.parse(toRotate), period);
            }
        }
        var css = document.createElement("style");
        css.type = "text/css";
        css.innerHTML = ".typewrite > .wrap { border-right: 0.08em solid #fff}";
        document.body.appendChild(css);
    };

    jconfirm.defaults = {
        theme: 'supervan'
    };

    $('.progress .progress-bar').progressbar();

    createflagrules();

    /* cookie user */
    $('.form_signin input[name="user_nick"]').val($.cookie('login'));

    /* permitir notificaciones */
    notificationdesktop();

    /* run tooltip bootstrap */
    run_tooltip();

    /* rum popover */
    $('[data-toggle="popover"]').popover({
        html: true,
        container: 'body'
    });
	
    /* login */
    $(document.body).on('submit','.form_signin',function(e) {
        e.preventDefault();      
        var form = $(this);
        var submit = form.find('button[type="submit"]');
        $('.form_signin .alert.alert-danger').stop(true, true).addClass('hidden').hide();
        /* Cada formulario usa sus propios campos, también el login modal. */
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Iniciando...");
        cmd.add({act: 'login', user_nick: form.find('[name="user_nick"]').val(), user_passw: form.find('[name="user_passw"]').val()},1);
        return false;
    });
    
    	/* Recuperar Pass*/
    $(document.body).on('submit','.form_rpass',function(e) {
        e.preventDefault();       
        var submit=$(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Enviando...");
        cmd.add({
            act: 'rpass',
            email_us: $('#email_us').val()
            },1); 
        return false;
    });
	
 	/* Reenviar codigo*/
    $(document.body).on('submit','.form_rcode',function(e) {
        e.preventDefault();       
        var submit=$(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Enviando...");
        cmd.add({
            act: 'rcode',
            email_us: $('#r_email_us').val()
            },1); 
        return false;
    });
    
	/* Tranferencia */
	/*$(document.body).on("submit", "#transferir_msg", function(e) {
		e.preventDefault();
		var submit = $(this).find('button[type="submit"]');
		submit.data("text", submit.html()), submit.prop("disabled", !0), submit.html("Transfiriendo...");
		var user = $("#transf_us").val(),
			msg = $("#transf_msg").val();
		if(0 == user || null == user || "0" == user) return hide_modal("transf"), 
        notif({
               msg: "<b>Error!</b> Antes de transferir seleccione un usuario...",
               type: "error",
               position: "center"
        });
		
		var nick = get(user, "nick");
		return cmd.add({act: "trasnf_msg",user: user,nick: nick,mess: msg}, 1), !1}); */
		
		/* Deja sms */
    $(document.body).on('submit','#send_msg',function(e) {
        e.preventDefault();
        if($('#us_to_sms').val()==null){
        alertify.warning('Selecciona un usuario!');
       return;
         }
         if($('#sms_to_us').val()==null){
         alertify.warning('Upss no puede haber campos vacios!');	
        return; 
         }         
        var submit = $(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Enviando...");
        cmd.add({
            act: 'enviar_mensaje',
            user_sel: $('#us_to_sms').val(),
            sms_to_us: $('#sms_to_us').val(),
            time: hora(),
        },1); 
        return false;
    });
    
    /* Deja sms directo */
    $(document.body).on('submit','#send_msg_d',function(e) {
        e.preventDefault();
        if($('#us_to_sms_d').val()==null){
        alertify.warning('Selecciona un usuario!');
       return;
         }
         if($('#sms_to_us_d').val()==null){
         alertify.warning('Upss no puede haber campos vacios!');	
        return; 
         }         
        var submit = $(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Enviando...");
        cmd.add({
            act: 'enviar_mensaje',
            user_sel: $('#us_to_sms_d').val(),
            sms_to_us: $('#sms_to_us_d').val(),
            time: hora(),
        },1); 
        return false;
    });
  
    /* registro */
    $(document.body).on('submit','.form_signup',function(e){
        e.preventDefault();      
        var submit = $(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Registrando...");
        cmd.add({
            act: 'signup', 
            user_nick: $('#reg_us').val(), 
            user_passw: $('#reg_passw').val(),
            user_passw_reper: $('#reg_passw_reper').val(),
            user_email: $('#reg_email').val(),
            user_age: $('#reg_age').val(), 
            user_sexo: $('#reg_sex').val()
        },1);
        return false;
    });

    /* changedata */
    $(document.body).on('submit','.form_changedata',function(e) {
        e.preventDefault();       
        var submit=$(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Guardando...");
        cmd.add({
            act: 'changedata',
            edad: $('#tx-pflage').val(),
            sexo: $('#tx-pflsex').val(),
            status: $('#tx-pflstatu').val(),
			email: $('#tx-email').val(),
            firma: escape($('#tx-firma').val()),
        },1); 
        return false;
    });

    /* form_changepref */
    $(document.body).on('submit','.form_changepref',function(e) {
        e.preventDefault();       
        var submit=$(this).find('button[type="submit"]');
        submit.data('text', submit.html());
        submit.prop('disabled', true);
        submit.html("Guardando...");
        if ($('#prefnopv').is(':checked')) $.cookie('nopv',1);
        else $.cookie('nopv',0);
        if ($('#prefsound').is(':checked')) $.cookie('sound',1);
        else $.cookie('sound',0);
        submit.html(submit.data('text')).attr('disabled',false);
        $('#modal-change-prefer').modal('hide');
        alertify.success('Preferencias guardadas...');      
        preferencias();
        return false;
    });

    /* change password */
    $(document.body).on('submit','#chgpassw',function(e) {
        e.preventDefault();
        var data=parsestr('act=chgpassw&'+$(this).serialize());
        cmd.add(data,1); 
        return false;
    });
	

    /* uban */
    $(document.body).on('submit','#form_uban',function(e) {
        e.preventDefault();
        var type = $('#uban_kill').val();
        if (type>1) return false;
        var user = $('#uban_user').val();
        var mot = $('#uban_motiv').val();
        cmd.add({act: 'kill',type: type,user: user,motivo: mot},1);
        $('#uban').modal('hide');
        return false;
    });

    /* mostrar emoticons */
    $(document.body).on('click','#showemot', function(e) {
        e.preventDefault();
        if ($('.emoticons').html()==''){
            $('.emoticons').html(create_emot());
        }
    });
	
	/* mostrar emojis */
    $(document.body).on('click','#showemojis', function(e) {
        e.preventDefault();
        if ($('.emojis').html()==''){
            $('.emojis').html(create_emojis());
        }
    });
	
	   /* mostrar Stickers */
    $(document.body).on('click','#showstick', function(e) {
        e.preventDefault();
        if ($('.stickers').html()==''){
            $('.stickers').html(create_stick());
        }
    });
	

    /* view message privado */
    $(document.body).on('click','ul#zone-header li', function() {
        var self = $(this);
        var zone = self.attr('zone');
        var user = self.attr('data-original-title')||undefined;

        if (tabsel==zone) return;

        sendwrite(0);
        $('#zone-boddy div[zone-id="'+tabsel+'"]').hide();
        $('#zone-boddy div[zone-id="'+zone+'"]').show();  
        maxscroll();  
        $('ul#zone-header').find('li.active').removeClass('active');
        self.addClass('active');

        /* cambiar tabsel */
        tabsel = zone;

        /* limpiar contador */
        if ($('#e'+zone).html()>0){
            var cn=parseInt($('#e'+zone).html());
            favicon.badge(favtotal-cn);
            favtotal=favtotal-cn;
        }
        $('#e'+zone).html(0).hide();

        if ($(window).width()>768) {
            $('#tx-mess').focus();
        }

        /* replace placeholder */
        if (user!=undefined) {
            if (!$('div.user[user-id="'+zone+'"]').get(0) || !$('div.user[user-id="'+zone+'"]').is(':visible')) {
                $('#tx-mess').attr({placeholder: '@offline', 'disabled': true});
				
            }else{
                $('#tx-mess').attr({placeholder: '@'+user, 'disabled': false});
            } 
            $('#addfile').prop('disabled',false); 
			
        }
		
		else{
            $('#tx-mess').attr({placeholder: 'Escribe algo...', 'disabled': false});
            $('#addfile').prop('disabled',false); 
        }     

        self.trigger('mouseleave')
    });

    /* close message */
    $(document.body).on('dblclick','ul#zone-header li', function() {
        var w = $(this).attr('zone');
        if (w==0) return false;
        var self = null;
        self=$(this).next().get(0);
        self=(self==null)?$(this).prev().get(0):self;
        $(self).trigger('click');
        $(this).trigger('mouseleave').remove();
        play("close");
    });

    /* close view profile */
    $(document.body).on('click','.view-profile .back',function(){
        $('.view-profile').animate({
            right: -350
        },400);
    });

    /* blokear usuario */
    $(document.body).on('click','.bloking',function(){
         var w = $(this).attr('bloking');
         var us = $(this).attr('user');
         switch(w){
            case '0':
                $(this).prop('disabled',true);
                /* blokear */
                cmd.add({act:'bloquear',us:us},1);
            break;
            case '1':
                $(this).prop('disabled',true);
                /* desblokear */
                cmd.add({act:'desbloquear',us:us},1);
            break;
         }
    });
	
    /* create pv */
    $(document.body).on('click','.user-list div.user,.init-charla', function() {        
        var user = $(this).attr('user-id');
        if (!$('div.user[user-id="'+user+'"]').get(0)) {
            return false;
        }
        $('.view-profile').animate({
            right: -350
        },400);
        if (user!=undefined && user!=null) {
            pv(user, 1);
        }
    });
    
    /* amigos */
    $(document.body).on('click','#btn_adda', function() {        
        var user = $(this).attr('user-nick');
        var foto = $(this).attr('user-thumb');
        chk_s.push(user);
        cmd.add({act: 'add_amigo', nick: user, us_thumb: foto, hora: hora()}, 1);
        $('#btn_adda').prop('disabled',true).html('Agregando...');
        
    });
    
    $(document.body).on('click','#btn_cancela', function() {        
        var user = $(this).attr('user-nick');
        var i = chk_s.indexOf(user);
        if (i !== -1) chk_s.splice(i, 1);
        cmd.add({act: 'decline_a', user: user, c_r: 1}, 1);
        $('#btn_cancela').prop('disabled',true).html('Cancelando...');
    });
    
    $(document.body).on('click','#btn_view_f', function() {        
        var user = $(this).attr('user-nick');
         ver_amigos(user);
    });
    
    /* enviar message */
    $('#tx-mess').keypress(function(e) {
        if ($(this).val()!='') {
            if (e.which==13) {                  
                $(this).attr('wri', 0);
                send_message();
            }
        }               
    }).keyup(function() {
        if (tabsel==0) return false;
        if ($(this).val()!='') {
            if (bloking['user_'+tabsel]) {
                return false;
            }
            sendwrite(tabsel);
        }
    });
	

    /* upload avatar */
    $(document.body).on('submit','#form-change-avatar', function(e){
        e.preventDefault;
        var options = {
            dataType: "json",
            uploadProgress: _progress,
            success: _success,
            error: _error,
            resetForm: true,
        };
        function _progress() {
            $('.js-upload-avatar').show();
        }
        function _success(j) {
            if(j) {
                switch(j.status) {
                    case 0: 
                       myalert(j.message);                            
                    break;
                    case 1:
                        var w = $('div.user[user-id="'+yo+'"]').attr('data').split('\|');
                        w[4]=j.message;
                        online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12]);
                        $('#thumb_sess').val(sess);
        notif({
               msg: "<b>Éxito!</b> Foto de Perfil Actualizada...",
               type: "success",
               position: "center"
			   });
					break;
	           }
                $('.js-upload-avatar').hide();
            }
        }
        function _error() { 
		 notif({
               msg: "<b>Error!</b> Disculpe ha ocurrido un error...",
               type: "error",
               position: "center"
			   });
            $('.js-upload-avatar').hide();
        }
        $(this).ajaxSubmit(options);
        return false;   
    });

    $(document.body).on('click','.adjuntos',function(e){
        e.stopPropagation();
    });

    /* upload file */
    $(document.body).on('submit','#form-upload', function(e) {
        e.preventDefault;
        var num = $('#files_contens TR').length;
        if (num>=10) {
        	notif({
               msg: "<b>Upss</b> Has alcanzado el límite de almacenamiento.",
               type: "danger",
               position: "center"
			   });           
            e.stopPropagation();
            return false;
        }
        var options = {
            dataType: "json",
            uploadProgress: _progress,
            success: _success,
            error: _error,
            resetForm: true,
        };
        function _progress() {
            $('.btn-upload-file').prop('disabled',true).html('Subiendo...');
        }
        function _success(j) {
            if(j) {
                switch(j.status) {
                    case 0: 
                       myalert(j.message);                            
                    break;
                    case 1: 
                        addfile(parseInt(num)+1,j.message);      
                    break;
                }
                $('#upload_sess').val(sess);
                $('.btn-upload-file').prop('disabled',false).html('Subir Fichero');
            }
        }
        function _error() { 
            notif({
               msg: "<b>Upss</b> Ha ocurrido un error!",
               type: "danger",
               position: "center"
			   }); 
            $('.btn-upload-file').prop('disabled',false).html('Subir Fichero');
        }
        $(this).ajaxSubmit(options);
        return false;   
    });

    $(document.body).mouseup(function(e) {
        var bt=(e.which<2)?0:1;
        var w=(e.target)?e.target:e.srcElement; 
        // El clic derecho abre el perfil; no encolar su cierre en ese mismo evento.
        if (w.id!='profile_view' && !(e.which === 3 && $(w).closest('.user-list div.user').length)) {
            var fn=0;
            $(w).parents().each(function() { 
                if (this==$('#profile_view').get(0)) fn=1;
            });
            if (fn==0){
                $('.view-profile').animate({
                    right: -350
                },400);
            }     
        }
        if (!$(w).hasClass('popover')) {            
            var fn=0;
            $(w).parents().each(function() { 
                if (this==$('.popover').get(0)) fn=1;
            });
            if (fn==0){ 
                $('[data-toggle="popover"]').popover('hide');       
            }     
        }
        if ($(window).width()<768) {
            if (!$(w).hasClass('user-list')) {            
                var fn=0;
                $(w).parents().each(function() { 
                    if (this==$('.user-list').get(0)) fn=1;
                    if (this==$('#profile_view').get(0)) fn=1;
                });
                if (fn==0){ 
                    $('.user-list').css({left:'calc(100% - 57px)'});     
                }     
            }
        }
    });

    $(document.body).on('click','#view_user_list',function(){
        if ($(this).attr('show')==0) {
            $('.user-list').css({left:0});
            $(this).attr('show',1);
        }else{
            $('.user-list').css({left:'calc(100% - 57px)'});
            $(this).attr('show',0);
        }
    });

    $(document.body).on('keyup','#search',function() {           
        if($(this).val()!='' && $(this).val().length > 2) {     
            clearTimeout($(this).data('time'));
            $('#search-results').show();           
            var w = setTimeout(function() {
               cmd.add({act: 'find', nick: $('#search').val()}, 1);
            },1000);
            $(this).data('time', w);
        }else{
            $('#search-results').hide();
            $('#search-results .dropdown-widget-header,#search-results-all').show();
            $('#search-results .dropdown-widget-body').html('<div class="loader-search mt10 mb10"></div>');
        }
    });

    $(document.body).on('click','#search',function() {
        if($(this).val()!='') {
            $('#search-results').show();
        }
    });

    $(document.body).on('click',function(e) {
        if(!$(e.target).is("#search")) {
            $('#search-results').hide();
        }
    });
    
    //buscar mobile
    
    $(document.body).on('keyup','#search-mobile',function() {           
        if($(this).val()!='' && $(this).val().length > 2) {     
            clearTimeout($(this).data('time'));
            $('#search-results-mobile').show();           
            var w = setTimeout(function() {
               cmd.add({act: 'find', nick: $('#search-mobile').val()}, 1);
            },1000);
            $(this).data('time', w);
        }else{
            $('#search-results-mobile').hide();
            $('#search-results-mobile .dropdown-widget-header,#search-results-mobile-all').show();
            $('#search-results-mobile .dropdown-widget-body').html('<div class="loader-search-mobile mt10 mb10"></div>');
        }
    });

    $(document.body).on('click','#search-mobile',function() {
        if($(this).val()!='') {
            $('#search-results-mobile').show();
        }
    });

    $(document.body).on('click',function(e) {
        if(!$(e.target).is("#search_mobile")) {
            $('#search-results-mobile').hide();
        }
    });
    //--------------------\\

    $(document.body).on('click','.dropdown-open',function(e) {
        e.stopPropagation();
    });
    
    $(document.body).on('click','.avatar .avatar-image .img-thumbnail',function() {
        var thumb = $(this).attr('avatar');
        if (thumb=='-') thumb = XC.url('storage/public/avatars/default.png');
        else thumb = XC.url('storage/public/avatars/450/') + thumb;
        $('#view_avatar').attr('href',thumb).trigger('click');
    });

});

var TxtType = function(el,toRotate,period) {
    this.toRotate = toRotate;
    this.el = el;
    this.loopNum = 0;
    this.period = parseInt(period, 10) || 2000;
    this.txt = '';
    this.tick();
    this.isDeleting = false;
};

TxtType.prototype.tick = function() {
    var i = this.loopNum % this.toRotate.length;
    var fullTxt = this.toRotate[i];

    if (this.isDeleting){
        this.txt = fullTxt.substring(0, this.txt.length - 1);
    }else{
        this.txt = fullTxt.substring(0, this.txt.length + 1);
    }

    this.el.innerHTML = '<span class="wrap">'+this.txt+'</span>';

    var that = this;
    var delta = 200 - Math.random() * 100;

    if (this.isDeleting) { 
        delta /= 2; 
    }

    if (!this.isDeleting && this.txt === fullTxt) {
        delta = this.period;
        this.isDeleting = true;
    } else if (this.isDeleting && this.txt === '') {
        this.isDeleting = false;
        this.loopNum++;
        delta = 500;
    }

    setTimeout(function() {
        that.tick();
    }, delta);
};

var app_title ="CyberOne";

function acttitle() {   
    var nick=(soy==null)?'Invitado':soy;
    var title=nick+" - "+app_title;
    return $(document).attr('title',title);
}

function run_tooltip() {
    if ($(window).width()<768) {
        /*! isMovile */
        return false;
    }
    $('[data-toggle="tooltip"]').tooltip({
        html: true,
        container: 'body'
    });
}

function search_open() {
    return $('#search-results,#search-results-mobile .dropdown-widget-body').html('');
}

function add_result(id,nick,sexo,age,thumb,group,start,status,ip,messages,priv,mudo,co,amigos) {
    var l = (thumb=='-')?XC.url('storage/public/avatars/default.png'):XC.url('storage/public/avatars/44/') + thumb;
    var j = join_data([id,nick,sexo,age,thumb,group,start,status,ip,messages,priv,mudo,co,amigos]);
    var pt = '<div class="data-container item-result">';
        pt+='<a>';
            pt+='<img class="data-avatar" src="'+l+'">';
        pt+='</a>';
        pt+='<div class="data-content">';
            pt+='<div class="pull-right">';
                pt+='<button class="btn btn-default btn-md" data-dismiss="modal" aria-hidden="true" user-nick="'+nick+'" onclick="profile(this);" data="'+j+'">';
                    pt+='Ver perfil';
                pt+='</button>'; 
 				
            pt+='</div>';
            pt+='<div>';
                pt+='<span class="name">';
                    pt+='<span class="stt'+group+'">'+nick+'</span>';
                    pt+='<br><small style="font-weight:normal;">['+groups[group]+']</small>';
                pt+='</span>';
            pt+='</div>';
        pt+='</div>';
    pt+='</div>';
    $('#search-results,#search-results-mobile .dropdown-widget-body').append(pt);
}

function hide_modal(modal) {
	$("#" + modal).modal("hide")
}

function search_close() {
    if ($('.item-result').length==0) {
       return $('#search-results .dropdown-widget-body').append('<div class="mt10 mb10 text-center"><p class="text-mute">No se encontraron resultados...</p></div>');
    }
    return false; 
}

function search_close_mobile() {
    if ($('.item-result').length==0) {
       return $('#search-results-mobile .dropdown-widget-body').append('<div class="mt10 mb10 text-center"><p class="text-mute">No se encontraron resultados...</p></div>');
    }
    return false; 
}

function join_data(w) {
    var ret='';
    for(t=0;t<w.length;t++){
        ret+=((ret=='')?'':'|')+w[t];
    }
    return ret;
}

function myemail(){
	cmd.add({act:'send_email'},1);
}

function user_email(mail) {
	$('.email-actual').html('<i class="icofont-ui-email"></i> Actual: <strong>'+mail+'</strong>'); 
}

var bloking = {};

function consola(m){
	alertify.success('Respuesta: '+m);
}

function profile(w) {
    var user=$(w).attr('data').split('\|');
    if(user[1]!=soy){
    $('#btn_adda').removeClass('hidden');
     $('#btn_cancela').addClass('hidden');
     }
    chk_ami(user[1]);
    chk_frd(user[1]);
    $('#search-results').hide();
    $('#btn_adda,#btn_view_f,#btn_cancela').attr('user-nick', user[1]);
    $('#btn_adda').attr('user-thumb', user[4]);
    /*$('#btn_dela').attr('user-nick', user[1]);
    cmd.add({act: 'chk_amigo', frd: user[1]}, 1);*/
    var thumb = (user[4]=='-' || user[4]==null)?XC.url('storage/public/avatars/default.png'):XC.url('storage/public/avatars/450/') + user[4];    
    var sexo = (user[2]=='m')?'Hombre':'Mujer';
	var blok = (bloking['user_'+user[0]])?true:false;
	
    /* soy yo o no esta en linea */
    if (user[0]==yo || !$('div.user[user-id="'+user[0]+'"]').get(0)) {
        $('.init-charla,.bloking,.add-amigo').hide();
        if (user[0]==yo) {
            var btn = '<button type="button" data-toggle="modal" href="#modal-change-data" class="btn btn-default btn-primary btn-block"><i class="icofont-camera"></i> Cambiar Avatar</button><button type="button" onclick="del_foto('+user[0]+',1);" class="btn btn-default btn-danger btn-block"><i class="icofont-trash"></i> Eliminar Avatar</button><button type="button" data-toggle="modal" href="#modal-change-prefer" class="btn btn-default btn-primary btn-block"><i class="icofont-ui-settings"></i> Preferencias</button>'
   
            $('.extra').html(btn);
        }else{
            $('.extra').html('');
        }
        if ((prv&2)==2 && user[0]!=yo) {
            $('.extra').append('<button type="button" disabled="" onclick="kill(\''+user[1]+'\','+user[0]+',0);" class="btn btn-default btn-danger btn-block"><i class="icofont-refresh"></i>Expulsar</button>');
        }
        if ((prv&4)==4 && user[0]!=yo) {
             $('.extra').append('<button type="button" onclick="kill(\''+user[1]+'\','+user[0]+',1);" class="btn btn-default btn-danger btn-block"><i class="icofont-ban"></i>Banear</button>');
        } 
        if ((prv&16)==16 && user[0]!=yo) {
            if (user[11]==0) {
                 $('.extra').append('<button type="button" disabled="" onclick="mutear('+user[0]+');" class="btn itm-mute btn-default btn-danger btn-block"><i class="icofont-ui-mute"></i>Mutear</button>');
            }else  $('.extra').append('<button type="button" disabled="" onclick="desmutear('+user[0]+');" class="btn itm-mute btn-default btn-block"><i class="icofont-ui-volume"></i>Desmutear</button>');      
        }         
        if (user[5]>=11 && $('div.user[user-id="'+user[0]+'"]').get(0)) {
             $('.extra').append('<button type="button" onclick="ver_mi_staff();" class="btn btn-default btn-danger btn-block"><i class="icofont-users-alt-5"></i> Mi Staff</button>');
        }   
        if (prv==255 && $('div.user[user-id="'+user[0]+'"]').get(0)) {
             $('.extra').append('<button type="button" onclick="adminuser('+user[0]+');" class="btn btn-default btn-danger btn-block"><i class="icofont-shield-alt"></i> Privilegios</button>');
        }   
    }
    else
    {
        /* no soy yo */
       $('.init-charla').attr('user-id',user[0]);
   $('.add-amigo,.ver-amigos').attr('user-nick',user[1]);
   $('.add-amigo').attr('user-thumb',user[4]);
   $('.init-charla,.bloking,.add-amigo').show();
        
        if (blok==false) {
           $('.bloking').attr({bloking:0,user:user[0]}).html('<i class="icofont-ui-block"></i> Bloquear usuario');
        }else{
            $('.bloking').attr({bloking:1,user:user[0]}).html('<i class="icofont-ui-block"></i> Desbloquear');  
        }

        $('.extra').html('');
        if ((prv&2)==2) {
            $('.extra').append('<button type="button" onclick="kill(\''+user[1]+'\','+user[0]+',0);" class="btn btn-danger btn-default btn-block"><i class="icofont-refresh"></I> Expulsar</button>');
        }
        if ((prv&4)==4) {
             $('.extra').append('<button type="button" onclick="kill(\''+user[1]+'\','+user[0]+',1);" class="btn btn-default btn-danger btn-block"><i class="icofont-ban"></i> Banear</button>');
        }

        if ((prv&16)==16) {
            if (user[11]==0) {
                 $('.extra').append('<button type="button" onclick="mutear('+user[0]+');" class="btn btn-danger itm-mute btn-default btn-block"><i class="icofont-ui-mute"></i> Mutear</button>');
            }else  $('.extra').append('<button type="button" onclick="desmutear('+user[0]+');" class="btn btn-danger itm-mute btn-default btn-block"><i class="icofont-ui-volume"></i> Desmutear</button>');      
        }
        if ((prv&4)==4) { 
             $('.extra').append('<button type="button" onclick="adm_del_foto('+user[0]+',1);" class="btn btn-default btn-danger btn-block"><i class="icofont-trash"></i> Quitar foto de Perfil</button>');
        }
        if (prv>=62) {
             $('.extra').append('<button type="button" onclick="adminuser('+user[0]+');" class="btn btn-primary btn-default btn-block"><i class ="icofont-shield"></i> Privilegios</button>');
        } 
    }

    if ((prv&1)==1) {
        var ip = '<small>[<a>'+long2ip(user[8])+'</a>]</small>';
    }else{
        var ip = '';
    }
    $('.avatar .avatar-image').css({'background-image': "url('"+thumb+"')"}).attr('avatar',user[4]);
    $('.info .unamenick').html('<span class="status-'+user[7]+'"></span>&nbsp;<span class="stt'+user[5]+'">'+user[1]+'</span>');
    $('.info small').html('['+groups[user[5]]+']');
    $('.info .data').html(sexo+', '+user[3]+' años '+ip);       
	$('.info .usr_sms').html('<i class="icofont-speech-comments"></i> Mensajes: '+user[9]); 
	if (user[0]!=yo) {
	$('.extra1').html('');
	$('.extra1').append('<button type="button" id="btn_dsms" onclick="dejar_sms_data(\''+user[1]+'\',\''+user[4]+'\');" data-toggle="modal" href="#sms_u_d" class="btn btn-primary btn-default btn-block"><i class="icofont-ui-messaging"></i> Dejar Mensaje</button>');
    $('#btn_adda').show();
	$('#btn_view_f').show();
}
   if (user[0]==yo) {
	$('.extra1 #btn_dsms').hide();
	$('#btn_adda').hide();
	$('#btn_dela').hide();
	$('#btn_cancela').addClass('hidden');
	$('#btn_view_f').hide();
    }
   if (user[0]==yo) {
		$('.info .t_amigos').hide();
	}else {
		$('.info .t_amigos').show();
		if(user[13]==0){
			$('.info .t_amigos').html('<i class="icofont-users-alt-4"></i> Sin Amigos');
			}else{
		    $('.info .t_amigos').html('<i class="icofont-users-alt-4"></i> Amigos: '+user[13]); 
		} }
    $('.view-profile').animate({
        right: 0
    },400);
}

function online(id,nick,sexo,edad,avatar,grupo,star,status,ip,messages,priv,mudo,localice,amigos,is_enter) {
	var sex = "m" == sexo ? "Hombre" : "Mujer",
		icon = "m" == sexo ? '<i class="icofont-user-male"></i>' : '<i class="icofont-user-female"></i>',
		thumb = "-" == avatar ? XC.url('storage/public/avatars/default.png') : XC.url('storage/public/avatars/44/') +  avatar,
		thumb2 = "-" == avatar ? XC.url('storage/public/avatars/default.png') : XC.url('storage/public/avatars/200/') + avatar,
		age = "-" == edad ? "" : ", " + edad + " a&ntilde;os",
		j = join_data([id, nick, sexo, edad, avatar, grupo, star, status, ip, messages, priv, mudo, localice, amigos, is_enter]);
	$('div.user[user-id="' + id + '"]').get(0) && $('div.user[user-id="' + id + '"]').remove(), id == yo ? (act_form({
		"tx-pflsex": sexo,
		"tx-pflage": edad,
		"tx-pflstatu": status,
		"tx-pflth": thumb2,
		myavatar: thumb
	}), 

	prv = parseInt(priv)) : null == us_transf["us_" + id] && (us_transf["us_" + id] = id);
	if ((grupo&16)==16)  {
       var simbolo='@';
    }else if((grupo&15)==15){
       var simbolo='$';
    }else if((grupo&14)==14){
       var simbolo='#';
    }else{
	   var simbolo='';
	}
    var animated = (is_enter!=null)?'animated bounceInLeft':'';
    var usertab = '<div id="usr-'+id+'" class="user '+animated+'" oncontextmenu="profile(this); return false;" data="'+j+'" user-id="'+id+'" user-nick="'+nick+'" user-grupo="'+grupo+'" user-avatar="'+avatar+'" user-amigos="'+amigos+'"><div><img src="'+thumb+'"  class="img-circle" width="42" height="40"></div><div><nick class="stt'+grupo+'">'+simbolo+nick+'</nick><small><span class="status-'+status+'"></span> '+sex+age+'</small>, <label class="stt'+grupo+'">'+groups[grupo]+'</label></div><div class="pull-right"><deco class="stt'+grupo+'">'+stars_html(star,sexo)+'</deco><sex>'+icon+'</sex><br><label class="fl_'+cou(localice)+' pull-right" style="margin-top:5px;"></label></div></div>';
    var f = false;
    var stt=parseInt(grupo);
    $('.user-list .user').each(function(){
        var mus=$(this).attr('user-nick').toLowerCase();
        var mst=parseInt($(this).attr('user-grupo'));
        if (mst<stt || (mst==stt && nick.toLowerCase()<mus)){
            f=true;
            $(this).before(usertab);
            return false;
        }
		if (id==yo) {
        act_form({'tx-pflsex':sexo,'tx-pflage':edad,'tx-pflstatu':status,'tx-pflth':thumb2,'myavatar':thumb});
        prv=parseInt(priv);
		}
    });
    if (f==false) $('.user-list').append(usertab);
    countusers();
}

function bloquear(id) {
    $('.bloking').attr({bloking:1}).html('<i class="icon-eye"></i> Desbloquear').prop('disabled',false);
    return bloking['user_'+id]=true;
}

function desbloquear(id) {
    $('.bloking').attr({bloking:0}).html('<i class="icon-shield"></i> Bloquear usuario').prop('disabled',false);
    return delete(bloking['user_'+id]);
}

function mutear(id,confirm) {
    var user=get(id,'nick'); 
    if (confirm==null) {
    	alertify.confirm("Deseas mutear a " +user,
        function(){
                  alertify.success('Usuario muteado correctamente!');
                  if(alertify.success){
                     mutear(id,1);
                  }
         });
    }else{
        $('.itm-mute').html('Desmutear').attr('onclick','desmutear('+id+')').prop('disabled',true);
        cmd.add({
            act:'mute',
            user:id,
            mute:1
        }, 1);
    }  
}
function adm_del_foto(id,confirm) {
    var user=get(id,'nick');
    if (confirm==1) {
    	alertify.confirm("Deseas eliminar la foto de perfil de " +user,
    function(){
                  if(alertify.confirm){
            cmd.add({
            act:'adm_del_foto',
            user:user,
            id:id
        }, 1);     
                  }
         });
    }else{
        alertify.error('Solicitud invalida!');
    }  
}

function del_foto(id,confirm) {
    var user=get(id,'nick');
    if (confirm==1) {
    	alertify.confirm("Deseas eliminar tu foto de perfil?",
        function(){
                  alertify.success('Foto de perfil eliminada!');
                  if(alertify.success){
            cmd.add({
            act:'del_foto',
            user:user
        }, 1);
                  }
         });
    }else{
    	alertify.error('Solicitud invalida!');
    }  
}

function desmutear(id,confirm) {
    var user=get(id,'nick');
    if (confirm==null) {
    	alertify.confirm("Deseas desmutear a " +user,
        function(){
                  alertify.success('Usuario desmuteado correctamente!');
                  if(alertify.success){
                     desmutear(id,1);
                  }
         });
    }else{
        $('.itm-mute').html('Mutear').attr('onclick','mutear('+id+')').prop('disabled',true);
        cmd.add({
            act:'mute',
            user:id,
            mute:0
        }, 1);
    }   
}

function response_mute(id,mute,oper) {
    var user=get(id,'nick');
    var operador=get(oper,'nick');
    var action=(mute==0)?'desmutea a':'deja mudo a';
    $('.itm-mute').prop('disabled',false);
    var us='';
    if (us=$('div.user[user-id="'+id+'"]').get(0)){
        var w=$('div.user[user-id="'+id+'"]').attr('data').split('\|');
        w[11]=mute;
        online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12]);
        write_msg(0,0,'sys','*** <b>'+operador+'</b> '+action+' <b>'+user+'</b>...','system');
        if (id==yo){
            var act=(mute==0)?'desmuteado':'muteado';
	Push.create('CyberOne!', {
             body: operador+' te ha '+act,
                   icon: XC.url('storage/public/avatars/default.png'),
                   timeout: 9000,               
                   vibrate: [100, 100, 100],    
             onClick: function() {
             console.log(this);
             }  
            });
        }
    }
}

function kick(u,t,m) {
cmd.add({
            act:'kill',
            user:u,
            type:t,
            motivo:m
        }, 1);
}

function kill(u,i,l) {
    act_form({
        uban_user:i,
        uban_kill:l
    });
    switch(l) {
         case 0:          
            $('#uban').find('.modal-title').html('Expulsar a '+u);
            $('#uban').find('button.btn-primary').html('Expulsar');
            $('#uban').modal('show');
        break;
        case 1:
            $('#uban').find('.modal-title').html('Banear a '+u);
            $('#uban').find('button.btn-primary').html('Banear');
            $('#uban').modal('show');
        break;
    }
}

function kit(w,t,m,o) {
    var n = get(w,'nick');
    var u = '';
    var r = (t==0)?'expulsado':'baneado';
    var p = (o=='*')?'':'por <b>'+o+'</b>';
    if (u=$('div.user[user-id="'+w+'"]').get(0)) {
        var ms='*** <b>'+n+'</b> ha sido '+r+' '+p+' [Motivo: <i>'+m+'</i>]';
        write_msg(0,0,'sys',ms,'system');
        $(u).remove();
    }   
    if (parseInt(w)==yo) {
        notif({
                 msg: "<b>Has sido "+r+"</b> Motivo: "+m,
                 type: "error",
				 position: "center"
              });
	    expulsar();
		

/*function keypresed() {
alert('TU TECLADO ESTA INUTILIZADO  Advertencia : Su Ip y geolocalizacion han sido enviadas a la base de datos para previo analisis..Cualquier ataque o intento de destruccion de sitio sera DENUNCIADO!!');
}*/
document.onkeydown=keypresed;
		
    }
}

var groups = ["", "Registrado", "Nivel 1", "Nivel 2", "Estrella", "Prince", "Princess", "Destacado", "Chico VIP", "Chica VIP", "Reina", "Asistente", "Operador", "Supervisor", "Sub-Admin", "Admin", "Webmaster"];

function adminuser(w) {
    if ($('div.user[user-id="'+w+'"]').get(0)) {
        var u=$('div.user[user-id="'+w+'"]').attr('data').split('\|');
        data = { 
            prof_id : u[0],
            prof_nick: u[1],
            prof_stars :  u[6],
            prof_stt : u[5],
        }
        if ($('#prof_stt').get(0)==null){
            var o='';
            if(prv<126){
            	$('#status_xone').html('<select class="form-control" id="prof_stt"><option value="1">Registrado</option><option value="2">Nivel 1</option><option value="3">Nivel 3</option><option value="4">Estrella</option><option value="5">Prince</option><option value="6">Princess</option><option value="7">Destacado</option><option value="8">Chico VIP</option><option value="9">Chica VIP</option><option value="10" class="hidden">Reina</option><option value="11" class="hidden">Asistente</option><option value="12" class="hidden">Operador</option><option value="13" class="hidden">Supervisor</option><option value="14" class="hidden">Sub-Admin</option><option value="15" class="hidden">Admin</option><option value="16" class="hidden">Webmaster</option></select>');
            $('#star4,#star5').hide();
            $('#priv_g_e,#priv_c_t').hide();
            }
            else if(prv==127){
            	$('#status_xone').html('<select class="form-control" id="prof_stt"><option value="1">Registrado</option><option value="2">Nivel 1</option><option value="3">Nivel 3</option><option value="4">Estrella</option><option value="5">Prince</option><option value="6">Princess</option><option value="7">Destacado</option><option value="8">Chico VIP</option><option value="9">Chica VIP</option><option value="10">Reina</option><option value="11">Asistente</option><option value="12">Operador</option><option value="13">Supervisor</option><option value="14">Sub-Admin</option><option value="15" class="hidden">Admin</option><option value="16" class="hidden">Webmaster</option></select>');
            $('#star4,#star5').hide();
            $('#priv_g_e,#priv_c_t').hide();
            }else{
            for (t in groups){
                if (groups[t]!='') o+='<option value="'+t+'">'+groups[t]+'</option>';
                else o+='<option class="hidden" disabled="" value="'+t+'">Selecciona un Estatus</option>';
                        }
            $('#star4,#star5').show();
            $('#priv_g_e,#priv_c_t').show();
            $('#status_xone').html('<select class="form-control" id="prof_stt">'+o+'</select>')    
            }
        }
        act_form(data);
        var p=1;
        do {
            c=((u[10]&p)==p)?true:false; 
            $('[priv='+p+']').prop('checked',c);
            p+=p;
        } while (p<255);
        if (prv<=64) $('.mypriv').hide();
        $('#adminuser').modal('show');
    }
}

function changepriv() {
    var us=$('#prof_id').val();
    var stars=$('#prof_stars').val();
    var stt=$('#prof_stt').val();
    var priv=0,cc=1;
    for(var t=1; t<9;++t){
        var ch=($('[priv='+cc+']').is(':checked'))?1:0;
        priv+=ch*cc;
        cc+=cc;
    }
    cmd.add({act:'save',us:us,stars:stars,stt:stt,priv:priv},1);
    return $('#adminuser').modal('hide');
}

function change(user,stt,priv,stars,oper) {
    var chgs=[];
    var us='';
    if (us=$('div.user[user-id="'+user+'"]').get(0)) {
        /* id,nick,sexo,age,thumb,group,start,status,ip,messages,priv,mudo */
        var w=$('div.user[user-id="'+user+'"]').attr('data').split('\|');
        if (w[10]!=priv) chgs.push('<b>privilegios</b>');
        if (w[5]!=stt) chgs.push('<b>estatus</b>');
        if (w[6]!=stars && w[2]=='m') chgs.push('<b>estrellas</b>');
        if (w[6]!=stars && w[2]=='f') chgs.push('<b>corazones</b>');
        ms='*** <b>'+get(oper,'nick')+'</b> cambia '+chgs.join(', ')+' de <b>'+w[1]+'</b>...';
        write_msg(0,0,'sys',ms,'system');
        w[5]=stt;w[6]=stars;w[10]=priv;
        online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12]);
    }
}

function act_form(j) {
    for(var t in j){
        if ($('#'+t).is('INPUT, SELECT, TEXTAREA')){  
            $('#'+t).val(j[t]);
        }else if ($('#'+t).is('IMG')){ 
            $('#'+t).attr('src',j[t]);
        }else $('#'+t).html(j[t]);
    }
}

function createflagrules() {
    var al='';  
    for (var t=0; t<=242;++t) {
        fl=cou(t);
        var x=(t%11)*16;
        var y=parseInt(t/11)*11;
        al+='.fl_'+fl+' {background:url('+XC.url('assets/img/fl.gif')+') -'+x+'px -'+y+'px no-repeat;height:11px;width:16px;vertical-align:middle;}';
    }
    $(document.body).append("<style>"+al+"</style>");
}

var ccv='CU,AP,EU,ANDD,AREE,AFG,ATGG,AIA,ALB,ARMM,ANT,AGOO,AQ,ARG,ASM,AUTT,AUS,ABWW,AZE,BIHA,BRBB,BGDD,BEL,BFA,BGR,BHR,BDII,BENJ,BMU,BRNN,BOL,BRA,BHSS,BTN,BV,BWA,BLRY,BLZZ,CAN,CC,CODD,CAFF,COGG,CHE,CIV,COKK,CHLL,CMR,CHNN,COL,CRI,CUB,CPVV,CX,CYP,CZE,DEU,DJI,DNKK,DMA,DOM,DZA,ECU,ESTE,EGY,ESHH,ERI,ESP,ETH,FIN,FJI,FLKK,FSMM,FROO,FRA,FX,GAB,GBR,GRDD,GEO,GUFF,GHA,GIB,GRLL,GMB,GINN,GLPP,GNQQ,GRC,GS,GTM,GUM,GNBW,GUYY,HKG,HM,HND,HRV,HTI,HUN,IDN,IRLE,ISRL,IND,IO,IRQQ,IRN,ISL,ITA,JAMM,JOR,JPN,KEN,KGZ,KHM,KIR,COMKM,KNA,PRKKP,KORR,KWT,CYMKY,KAZZ,LAO,LBN,LCA,LIE,LKA,LBRR,LSO,LTU,LUX,LVA,LBYY,MAR,MCO,MDA,MDGG,MHL,MKD,MLI,MMR,MNG,MACO,MNPP,MTQQ,MRT,MSR,MLTT,MUS,MDVV,MWI,MEXX,MYS,MOZZ,NAM,NCL,NER,NFK,NGA,NIC,NLD,NOR,NPL,NRU,NIUU,NZL,OMN,PAN,PER,PYFF,PNGG,PHL,PAKK,POLL,SPMPM,PCNN,PRI,PSE,PRTT,PLWW,PRYY,QAT,REU,ROU,RUS,RWA,SAU,SLBB,SYCC,SDN,SWEE,SGP,SHN,SVNI,SJM,SVKK,SLE,SMR,SENN,SOM,SURR,STP,SLVV,SYR,SWZZ,TCA,TCDD,TF,TGO,THA,TJK,TKL,TLSM,TKMN,TUNO,TONP,TURR,TTO,TUVV,TWN,TZA,UKRA,UGA,UM,USA,URYY,UZB,VAT,VCT,VEN,VGB,VIR,VNM,VUT,WLFF,WSM,YEM,YT,SCGCS,ZAF,ZMB,ZR,ZWE,A1,A2,O1'.split(',');

var contry_name = Array("Desconocido", "Asia/Pacific Region", "Europe", "Andorra", "United Arab Emirates", "Afghanistan", "Antigua and Barbuda", "Anguilla", "Albania", "Armenia", "Netherlands Antilles", "Angola", "Antarctica", "Argentina", "American Samoa", "Austria", "Australia", "Aruba", "Azerbaijan", "Bosnia and Herzegovina", "Barbados", "Bangladesh", "Belgium", "Burkina Faso", "Bulgaria", "Bahrain", "Burundi", "Benin", "Bermuda", "Brunei Darussalam", "Bolivia", "Brazil", "Bahamas", "Bhutan", "Bouvet Island", "Botswana", "Belarus", "Belize", "Canada", "Cocos (Keeling) Islands", "Congo, The Democratic Republic of the", "Central African Republic", "Congo", "Switzerland", "Cote D'Ivoire", "Cook Islands", "Chile", "Cameroon", "China", "Colombia", "Costa Rica", "Cuba", "Cape Verde", "Christmas Island", "Cyprus", "Czech Republic", "Germany", "Djibouti", "Denmark", "Dominica", "Dominican Republic", "Algeria", "Ecuador", "Estonia", "Egypt", "Western Sahara", "Eritrea", "Spain", "Ethiopia", "Finland", "Fiji", "Falkland Islands (Malvinas)", "Micronesia, Federated States of", "Faroe Islands", "France", "France, Metropolitan", "Gabon", "United Kingdom", "Grenada", "Georgia", "French Guiana", "Ghana", "Gibraltar", "Greenland", "Gambia", "Guinea", "Guadeloupe", "Equatorial Guinea", "Greece", "South Georgia and the South Sandwich Islands", "Guatemala", "Guam", "Guinea-Bissau", "Guyana", "Hong Kong", "Heard Island and McDonald Islands", "Honduras", "Croatia", "Haiti", "Hungary", "Indonesia", "Ireland", "Israel", "India", "British Indian Ocean Territory", "Iraq", "Iran, Islamic Republic of", "Iceland", "Italy", "Jamaica", "Jordan", "Japan", "Kenya", "Kyrgyzstan", "Cambodia", "Kiribati", "Comoros", "Saint Kitts and Nevis", "Korea, Democratic People's Republic of", "Korea, Republic of", "Kuwait", "Cayman Islands", "Kazakstan", "Lao People's Democratic Republic", "Lebanon", "Saint Lucia", "Liechtenstein", "Sri Lanka", "Liberia", "Lesotho", "Lithuania", "Luxembourg", "Latvia", "Libyan Arab Jamahiriya", "Morocco", "Monaco", "Moldova, Republic of", "Madagascar", "Marshall Islands", "Macedonia", "Mali", "Myanmar", "Mongolia", "Macau", "Northern Mariana Islands", "Martinique", "Mauritania", "Montserrat", "Malta", "Mauritius", "Maldives", "Malawi", "Mexico", "Malaysia", "Mozambique", "Namibia", "New Caledonia", "Niger", "Norfolk Island", "Nigeria", "Nicaragua", "Netherlands", "Norway", "Nepal", "Nauru", "Niue", "New Zealand", "Oman", "Panama", "Peru", "French Polynesia", "Papua New Guinea", "Philippines", "Pakistan", "Poland", "Saint Pierre and Miquelon", "Pitcairn Islands", "Puerto Rico", "Palestinian Territory", "Portugal", "Palau", "Paraguay", "Qatar", "Reunion", "Romania", "Russian Federation", "Rwanda", "Saudi Arabia", "Solomon Islands", "Seychelles", "Sudan", "Sweden", "Singapore", "Saint Helena", "Slovenia", "Svalbard and Jan Mayen", "Slovakia", "Sierra Leone", "San Marino", "Senegal", "Somalia", "Suriname", "Sao Tome and Principe", "El Salvador", "Syrian Arab Republic", "Swaziland", "Turks and Caicos Islands", "Chad", "French Southern Territories", "Togo", "Thailand", "Tajikistan", "Tokelau", "Turkmenistan", "Tunisia", "Tonga", "East Timor", "Turkey", "Trinidad and Tobago", "Tuvalu", "Taiwan", "Tanzania, United Republic of", "Ukraine", "Uganda", "United States Minor Outlying Islands", "United States", "Uruguay", "Uzbekistan", "Holy See (Vatican City State)", "Saint Vincent and the Grenadines", "Venezuela", "Virgin Islands, British", "Virgin Islands, U.S.", "Vietnam", "Vanuatu", "Wallis and Futuna", "Samoa", "Yemen", "Mayotte", "Serbia and Montenegro", "South Africa", "Zambia", "Zaire", "Zimbabwe", "Anonymous Proxy", "Satellite Provider", "Other");

function country(w){ 
    var w=parseInt(w); 
    return contry_name[w];
}

function cou(q) { 
    q=parseInt(q); 
    var w=ccv[q].toLowerCase(); 
    if (w.length<4){ 
        return w.substr(0,2);
    } else if (w.length==4){ 
        return w.substr(0,1)+w.substr(3,1);
    } else return w.substr(3); 
}

function showrating(w) {
    if ($(w).attr('show')==0) {
        cmd.add({act:'rating'},1);
        $(w).attr('show',1);
    }
}

function showranking() {
    $('.rating').html('');
}

var rating_pos = 0;
function insert_rating(id,nick,sexo,age,thumb,group,start,status,ip,messages,priv,mudo,co,amigos) {
    rating_pos++;
    var l = (thumb=='-')?XC.url('storage/public/avatars/default.png'):XC.url('storage/public/avatars/44/') + thumb;
    var j = join_data([id,nick,sexo,age,thumb,group,start,status,ip,messages,priv,mudo,co,amigos]);
    var pt = '<div class="data-container item-result">';
        pt+='<a>';
            pt+='<img class="data-avatar" src="'+l+'">';
        pt+='</a>';
        pt+='<div class="data-content">';
            pt+='<div class="pull-right">';
                pt+='<button class="btn btn-default btn-md" user-nick="'+nick+'" onclick="profile(this);" data="'+j+'">';
                    pt+='Ver perfil';
                pt+='</button>';                                      
            pt+='</div>';
            pt+='<div>';
                pt+='<span class="name">';
                    pt+='<span class="stt'+group+'">'+rating_pos+'.-'+nick+'</span>';
                    pt+='<p style="font-weight:normal;margin-top:0px;"><i class="icofont-speech-comments"></i> '+messages+' | <i class="icofont-users-alt-4"></i> '+amigos+'</p>';            
 pt+='</span>';
            pt+='</div>';
        pt+='</div>';
    pt+='</div>';
    $('.rating').append(pt);
}

function long2ip(w) {
    var l = parseInt(w,16);
    var ip = '0.0.0.0'; 
    if (!isNaN(l) && (l>=0 || l<=4294967295)) {
        ip=Math.floor(l/Math.pow(256,3))+'.'+Math.floor((l%Math.pow(256,3))/Math.pow(256,2))+'.'+Math.floor(((l%Math.pow(256,3))%Math.pow(256,2))/Math.pow(256,1))+'.'+Math.floor((((l%Math.pow(256,3))%Math.pow(256,2))%Math.pow(256,1))/Math.pow(256,0));
    }  
    return ip;
}

function show_login_ac() {
    $('#modal-change-data').modal('hide');
    $('#modal-login').modal('show');
}

function signup(w,e) {
    switch(w) {
        case '0':
        $('.form_signup').html('<div class="text-center" style="padding-bottom:25px;"><h1><i class="icon-note"></i></h1><p>Su registro se ha completado!<p>Ahora puede acceder a nuestro sitio...</p></p>');
        break;
        case '1':
        var _submit = $('.form_signup').find('button[type="submit"]');
        _submit.html(_submit.data('text')).attr('disabled',false);
        myalertify(e);
        break;
        case '2':
	    $('.form_rpass').html('<div class="text-center" style="padding-bottom:25px;"><h1><i class="icon-check"></i></h1><p>Éxito!<p>Te hemos enviado un email con los pasos para cambiar tu clave...</p></p>');
        break;
		case '3':
	    $('.form_rcode').html('<div class="text-center" style="padding-bottom:25px;"><h1><i class="icon-check"></i></h1><p>Éxito!<p>Te hemos enviado un email con un nuevo codigo...</p></p>');
        break;
		case '4':
        $('.form_signup').html('<div class="text-center" style="padding-bottom:25px;"><h1><i class="icon-note"></i></h1><p>Su registro se ha completado!<p>Te hemos enviado un email de activaci&oacute;n para que verifiques tu cuenta...</p></p>');
        break;
		case '5':
        var _submit = $('.form_rpass').find('button[type="submit"]');
        _submit.html(_submit.data('text')).attr('disabled',false);
        myalertify(e);
        break;      
    }
}

var twr = null;
function sendwrite(w) {
    /* no enviar mas de una vez */
    if ($('#tx-mess').attr('wri') != w) {
        /* enviar cmd */
        cmd.add({act: 'write', dest: tabsel, wri: (w == 0 ? 0 : 1)}, 1);
        $('#tx-mess').attr('wri', w);
        /* clear interval si existe */
        clearTimeout(twr);
        if (w != 0) {
            /* auto quitar a los 20 segundos */
            twr = setTimeout(function() {
                $('#tx-mess').attr('wri', 0);
            }, 20000);
        }         
    }
}

var wtrs = [];
function write(w,j) {
    switch(j){
        case '1':
            if ($('#zone-header li[zone="'+w+'"]').get(0)) {
                if (bloking['user_'+w]) return false;
                if ($('.wtin'+w).get(0)) $('.wtin'+w).remove();
                var user = get(w,'nick');
                var ms = "@"+user+" <img src='"+XC.url('assets/img/writing.gif')+"' style='width:76px;height:15px; vertical-align:middle;'>";
                write_msg(w,yo,'sys',ms,'system wtin'+w);
                if ($('ul#zone-header li[zone="'+w+'"]').get(0) && tabsel!=w) {
                    $('ul#zone-header li[zone="'+w+'"]').addClass('escribiendo');
                }
            }
            if ($('ul#zone-header li[zone="'+w+'"]').get(0)){
                play("write");
            }
            wtrs['w'+w]=setTimeout(function() {
                write(w,0);
            }, 20000);
        break;
        default:
            if (wtrs['w'+w]!=null) {
                clearTimeout(wtrs['w'+w]);
                delete(wtrs['w'+w]);
            }
            $('.wtin'+w).remove();
            if ($('ul#zone-header li[zone="'+w+'"]').hasClass('escribiendo')) $('ul#zone-header li[zone="'+w+'"]').removeClass('escribiendo');
        break;
    }
}

function parsestr(w) {
    ret = {};
    w = w.split('\&');
    for (var t = 0; t < w.length; ++t) {
        var pr = w[t].split('=');
        ret[pr[0]] = pr[1];
    }
    return ret;
}

function contchar(w,j) {
    var ret = 0;
    var a = w.indexOf(j);
    while (a!=-1) { 
        ret++;
        w = w.substr(a+j.length);
        var a = w.indexOf(j)
    }
    return ret;
}

function changeprof(id,status,sexo,edad,firma,email) {
    if (id==yo){
        $('#modal-change-data').modal('hide');
        var _submit=$('.form_changedata').find('button[type="submit"]');
        _submit.html(_submit.data('text')).attr('disabled',false);
    }
    if ($('div.user[user-id="'+id+'"]').get(0)){
        var stados=['','online','offline','ausente'],sex={'m': 'Masculino','f': 'Femenino'},chg=[];
        var w=$('div.user[user-id="'+id+'"]').attr('data').split('\|');
        if (w[3]!=edad) chg.push("edad a <b>"+edad+"</b> a&ntilde;os");
        if (w[2]!=sexo) chg.push("sexo a <b>"+sex[sexo]+"</b>");
        if (w[7]!=status) chg.push("modo <b>"+stados[status]+"</b>");
        w[7]=status;w[2]=sexo;w[3]=edad;
        if (chg.length>0) {
            online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12],w[13]);
            write_msg(0,0,'sys','*** <b>'+w[1]+'</b> cambia '+chg.join(', ')+'...','system');
        }    
    }
}

function topic(w) {
    $('.topic,#topic').html(unescape(w));
}

function savetopic(num) {
    var button = $('#modal-change-topic').find('button.btn-primary');
    if (num==0) {     
        if (prv&255==255) {
            button.prop('disabled', true).html('Guardando...');
            cmd.add({act:'topic',text:escape($('#topic').val())},1);
        }else return false;
    }else if(num==1) {
        $('#modal-change-topic').modal('hide');
        button.prop('disabled', false).html('Guardar');
		notif({
               msg: "<b>Topic</b> Has modificado el <b>topic</b> correctamente...",
               type: "success",
               position: "center"
    });
    }    
}

function changethumb(id,thumb) {
    if ($('div.user[user-id="'+id+'"]').get(0)) {
        if (id!=yo) {
            var w = $('div.user[user-id="'+id+'"]').attr('data').split('\|');
            w[4]=thumb;
            online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12]);
        }
        if (id=yo) {
            $('#thumb_sess').val(sess);
        }
    }
}

function signin(id,nick,sexo,edad,avatar,grupo,estrellas,status,ip,mensajes,priv,mudo,localice,firma,nav,platform,estado) {
$('body').removeClass('xc-guest');
if ($(window).width()<768) {
    $('.navbar-brand').hide();
}
$('.log-false,.start,.register').hide();
	if (priv>=1) {
    }
    $('#uspreferencias,#usperfil').removeClass('hidden');
	$('.log-true,.navbar-search-user').show();
	$('.opcion1').removeClass('hidden');
	$('.notify,.sms,.s_amigos').removeClass('hidden');
    $('#mynavbar').removeClass('container').addClass('container-fluid');
    $('.dropdown-user-opcion li').addClass('vis');
    if (priv&8==8) {
        $('.qban').each(function(){
            $(this).removeClass('hidden')
        });
    } 
    if ((priv&255)==255 ) {
        $('.acp').each(function(){
            $(this).removeClass('hidden')
        });
        $('.lisorteo').each(function(){
            $(this).removeClass('hidden')
        });
        $('.tpic').each(function(){
            $(this).removeClass('hidden')
        });
    }
       /////////////////////////////
    /*Permiso para enviar fotos*/
		if (media.fotos==1 || priv>126) $('#addfile').show();
        else $('#addfile').hide(); 
        /*Permiso para enviar audios*/
        if (media.audio==1 || priv>126) $('#addaudio').show();
        else $('#addaudio').hide(); 
        /*Permiso para compartir videos ytb*/
        if (media.ytb==1 || priv>126) $('#addytb').show();
        else $('#addytb').hide(); 
        //////////////////////////////
    if ($(window).width()<768) $('.acp').addClass('hidden');
    if ($(window).width()<768)  $('#view_user_list').removeClass('hidden'); 
    else $('#cntonline').removeClass('hidden');
    $('#modal-login').modal('hide');
    yo=id,soy=nick,start=1;
    $.cookie('login',soy); 
    cliente.startcheck();   
    preferencias();
    acttitle();
    enter(id,nick,sexo,edad,avatar,grupo,estrellas,status,ip,mensajes,priv,mudo,localice,firma,nav,platform,estado);
    chk_sol_a();
    $('#thumb_sess,#upload_sess').val(sess);
    play("login");
    $('[data-plugin="switchery"]').each(function (idx, obj) {
        new Switchery($(this)[0], $(this).data());
    });
    /*   
    window.history.pushState({path:window.location+'?start=1'}, '', window.location+'?start=1');
    */
}
function logout() {
    $('body').addClass('xc-guest');
    $('.navbar-brand').show();
	$('.log-false,.start,.register').show();
	$('#uspreferencias,#usperfil,.qban').addClass('hidden');
	$('.opcion1').addClass('hidden');
	$('.notify,.sms,.s_amigos').addClass('hidden');
    $('.log-true,.navbar-search-user').hide();
    $('#mynavbar').removeClass('container-fluid').addClass('container');
    play("logout");
    $('.dropdown-user-opcion li').removeClass('vis');
    if ($('#view_user_list').is(':visible')) $('#view_user_list').addClass('hidden');
    cliente.endcheck();
    // Una entrada nueva debe partir de su propio cursor, no de eventos de la sesion anterior.
    cliente.server = 0;
    clearTimeout(intervaloT);
    cliente.init = 0;
    cliente.ping = 6;
    prv = 0, start = 0;
    reset_signin_buttons();
    $('.form_signin input[name="user_passw"]').val('');
    if (window.XCLanding) window.XCLanding.resetPassword();
    acttitle();
    $('#myavatar').attr('src', XC.url('storage/public/avatars/default.png'));
}

function expulsar() {
    $('body').addClass('xc-guest');
    $('.navbar-brand').show();
	$('.log-false,.start,.register').show();
	$('#uspreferencias,#usperfil,.qban').addClass('hidden');
	$('.opcion1').addClass('hidden');
	$('.notify,.sms,.s_amigos').addClass('hidden');
    $('.log-true,.navbar-search-user').hide();
    $('#mynavbar').removeClass('container-fluid').addClass('container'); 
    $('.dropdown-user-opcion li').removeClass('vis');
    if ($('#view_user_list').is(':visible')) $('#view_user_list').addClass('hidden');
    cliente.endcheck();
    // Una entrada nueva debe partir de su propio cursor, no de eventos de la sesion anterior.
    cliente.server = 0;
    clearTimeout(intervaloT);
    cliente.init = 0;
    cliente.ping = 6;
    prv = 0, start = 0;
    reset_signin_buttons();
    $('.form_signin input[name="user_passw"]').val('');
    if (window.XCLanding) window.XCLanding.resetPassword();
    acttitle();
    $('#myavatar').attr('src', XC.url('storage/public/avatars/default.png'));
    $('.navbar-brand').show();
}

function close() { /* close session */
    		alertify.confirm("¿Seguro que deseas salir?",
        function(){
                  alertify.success('Sesion cerrada correctamente!');
                  if(alertify.success){
                     logout();
                     quit(1);
            $('.navbar-brand').show();
                         setTimeout(function() {
       $('#error_login').slideUp('slow');
}, 1000); 
                  }
         });
}

function sessionend() {
    return false;
}


function malapalabra(w) { /* invoke bye */
    if (yo!=0){
        var p=(w==null)?4:4;
        if(prv!=255){
        cmd.add({act:'bye',motivo:p},4);
        }
    }
}

function quit(w) { /* invoke bye */
    if (yo!=0){
        var p=(w==null)?1:2;
        cmd.add({act:'bye',motivo:p},1);
    }
}

function bye(i,m) { /* id,motivo  i = myself en el server */
    if (!i) return false;  
    
    var us='';
    var mot=["No responde","Cerr&oacute; el Navegador","Se desconecta del Chat","Inactividad en el chat","Vocabulario incorrecto..."];

    if (us=$('div.user[user-id="'+i+'"]').get(0)) {
        var nick = $(us).attr('user-nick');
        var ms='*** Sale: <nick class="stt'+$(us).attr('user-grupo')+'" onclick="mention(\''+nick+'\');">'+nick+"</nick> <i>["+mot[m]+"]</i>";
       write_msg(0,0,'sys',ms);
        $(us).fadeOut(500,function() { 
            $(us).remove(); 
        });
        countusers();
    }
    

    /* Si ya salimos localmente, la confirmacion no debe volver a cerrar
       la sesion ni borrar el cursor de un login en la misma respuesta. */
    if (i==yo && start!=0) {
        if (m=='3') {
            $.alert({
                title: 'Has sido desconectado',
                content: 'Motivo: Inactividad en el chat'
            });
        }    
        logout(); 
    }
}

function countusers() {
    var u=$('div.user').length,set=(u>250)?u+50:u;
    return $('#cntonline').find('.badge').html(set);
}

function reset_signin_buttons() {
    $('.form_signin button[type="submit"]').each(function () {
        var button = $(this);
        var original = button.data('text');
        if (original != null) button.html(original);
        button.prop('disabled', false);
    });
}

function log_error(w) {
    var mot = ['No existe el usuario...','Contrase&ntilde;a incorrecta...','Estas baneado del servidor...','Su cuenta no esta activada. <a data-toggle="modal" data-dismiss="modal" href="#modal-rcode">Re-enviar codigo de activacion?</a>',''];
    var self = $('.form_signin').filter(function () {
        return $(this).find('button[type="submit"]').prop('disabled');
    });
    if (!self.length) self = $('.form_signin:visible').first();
    var err = self.find('.alert.alert-danger');
    reset_signin_buttons();
    return err.html(mot[w]).removeClass('hidden').slideDown();
}

function rpass_error(w) {
    var mot = ['Upss, e-mail incorrecto.','Cuenta pendiente de activacion!','No se pudo enviar el correo. Intentelo de nuevo mas tarde.'];
    var self = $('.form_rpass');
    var err = self.find('.alert.alert-danger');
    var _submit = self.find('button[type="submit"]');
    _submit.prop('disabled', false);
    _submit.html(_submit.data('text'));
    return err.html(mot[w]).removeClass('hidden').slideDown();
}

function rcode_error(w) {
    var mot = ['Upss, e-mail incorrecto.','Su cuenta ya esta activada!','No se pudo enviar el correo. Intentelo de nuevo mas tarde.'];
    var self = $('.form_rcode');
    var err = self.find('.alert.alert-danger');
    var _submit = self.find('button[type="submit"]');
    _submit.prop('disabled', false);
    _submit.html(_submit.data('text'));
    return err.html(mot[w]).removeClass('hidden').slideDown();
}

function start_complete(){

    for(var t in stats.rating){
        var pt=stats.rating[t].split("\|");
        var pos=$('img.img-rating').length+1;
		var img = (pt[1]=='-')?XC.url('storage/public/avatars/default.png'):XC.url('storage/public/avatars/44/') + pt[1];
        var user='<div data-toggle="tooltip" data-original-title="'+pt[0]+'<br> '+pt[2]+' mensajes"><img src="'+img+'" class="img-rating img-circle" /><pos>'+pos+'</pos></div>';
        if ($('.showrating IMG').length>0) $('.showrating').append(user);
        else $('.showrating').html(user);
    }

    for(var t in stats.staff){
        var pt=stats.staff[t].split("\|");
		var img = (pt[1]=='-')?XC.url('storage/public/avatars/default.png'):XC.url('storage/public/avatars/44/') + pt[1];
        var user='<div data-toggle="tooltip" data-original-title="'+pt[0]+'"><img src="'+img+'" class="img-circle" /></div>';
        if ($('.showstaff IMG').length>0) $('.showstaff').append(user);
        else $('.showstaff').html(user);
    }

    if ($('.showstaff IMG').length==0) $('.showstaff').html('<small>Ningun Miembro Conectado</small>');
    if ($('.showrating IMG').length==0) $('.showrating').html('<small>No hay Miembros Populares</small>');

    $('#cntonline').find('.badge').html(stats.online);
	
	var day = [];
    var visita = [];
    var max = [];
    for(var k in stats.visitas){
        day.push(k);
        visita.push(stats.visitas[k]);
    }
    for(var j in stats.max){
        max.push(stats.max[j]);
    }

    var data = {
        labels: day,
        datasets: [
            {
                label: "Total de visitas",
                fillColor: "rgba(0,194,146,0.2)",
                strokeColor: "rgba(0,194,146,1)",
                pointColor: "rgba(0,194,146,1)",
                pointStrokeColor: "#fff",
                pointHighlightFill: "#fff",
                pointHighlightStroke: "rgba(0,194,146,1)",
                data: visita
            },
            {
                label: "Max. Conectados",
                fillColor: "rgba(151,187,205,0.2)",
                strokeColor: "rgba(151,187,205,1)",
                pointColor: "rgba(151,187,205,1)",
                pointStrokeColor: "#fff",
                pointHighlightFill: "#fff",
                pointHighlightStroke: "rgba(151,187,205,1)",
                data: max
            }  
        ]
    };
    $("#total_de_users").html(stats.total);
    $("#total_de_users_m").html(stats.masculino);
    var pox_m=(stats.masculino*100)/stats.total;
    $(".total_de_users_m").attr('data-transitiongoal',pox_m).progressbar();
    $("#total_de_users_f").html(stats.total-stats.masculino);
    var pox_f=((stats.total-stats.masculino)*100)/stats.total;
    $(".total_de_users_f").attr('data-transitiongoal',pox_f).progressbar();
    return run_tooltip();
}

function alert_warning(tipo,mensaje){
    return alertify.warning(mensaje);
}

function myalert(w) {
    alertify.warning(w);
}

function myalertify(w) {
    alertify.warning(w);
}

function chgpassw() {
    $('#changePass').modal('hide');
    alertify.success('Contraseña Cambiada Satisfactoriamente!');
}

function pv(u,f) {
    
    /* no pv my user */
    if (u==yo) return false;

    if ($(window).width()<768) {
        if ($('#view_user_list').attr('show')==1) {
            $('.user-list').css({left:'calc(100% - 57px)'});
            $('#view_user_list').attr('show',0);
        }
    }

    /* existe */
    if ($('#zone-header li[zone="'+u+'"]').get(0)) 
    {       
        if (f == 1) $('ul#zone-header li[zone="'+u+'"]').trigger('click');
    }
    else
    {
        if (!$('#zone-boddy div[zone-id="'+u+'"]').get(0)) 
        {
            $('#zone-boddy').append('<div zone-id="'+u+'"></div>');
        }

        play("open");

        /* contador de msg */
        var edata = '<span id="e'+u+'" class="edata">0</span>';
                
        /* create pv header */
        $('#zone-header')
        .append('<li zone="'+u+'" data-toggle="tooltip" data-original-title="'+get(u,'nick')+'">'+edata+'<img src="'+get(u,'avatar')+'" class="img-circle img-thumbnail"></li>');

        run_tooltip();

        /* forzar apertura */
        if (f == 1) $('ul#zone-header li[zone="'+u+'"]').trigger('click');
        else $('#zone-boddy div[zone-id="'+u+'"]').hide();
    }
}

function get(i,e) {
    var w='';           
    switch(e){
        case 'nick':
            w = $('div.user[user-id="'+i+'"]').attr('user-nick');
        break;
        case 'grupo':
            w = $('div.user[user-id="'+i+'"]').attr('user-grupo');
        break;
        case 'avatar':
            w = $('div.user[user-id="'+i+'"]').attr('user-avatar');
            if (w=='' || w==null || w=='-') {
                w = XC.url('storage/public/avatars/default.png');
            }else{
                w = XC.url('storage/public/avatars/44/')+w;
            }
        break;
        case 'avatar_m':
            w = $('div.user[user-id="'+yo+'"]').attr('user-avatar');
            if (w=='' || w==null || w=='-') {
                w = XC.url('storage/public/avatars/default.png');
            }else{
                w = XC.url('storage/public/avatars/44/')+w;
            } 
        break;
        case 'av-1':
            w = $('div.user[user-id="'+i+'"]').attr('user-avatar');
            if (w=='' || w==null || w=='-') {
                w = XC.url('storage/public/avatars/default.png');
            }else{
                w = XC.url('storage/public/avatars/200/')+w;
            }
        break;
        case 'av-2':
            w = $('div.user[user-id="'+i+'"]').attr('user-avatar');
            if (w=='' || w==null || w=='-') {
                w = XC.url('storage/public/avatars/default.png');
            }else{
                w = XC.url('storage/public/avatars/450/')+w;
            }
        break;
            case 'avatar_g':
            w = $('div.user[user-id="'+yo+'"]').attr('user-avatar');
            if (w=='' || w==null || w=='-') {
                w = XC.url('storage/public/avatars/default.png');
            }else{
                w = XC.url('storage/public/avatars/450/')+w;
            }
        break;
        default: " ";
    }
    return w;
}
    //enviar mensaje " diferente de write_msg "  
function send_message() { 
    var msg = badwords(length30($.trim($('#tx-mess').val())));
    var unique = uniqueid(8);
    var format = getfmt();
    var emot = contchar(msg, ':');
    if (emot>6) {
		notif({
               msg: "<b>Opss</b> No se admite m&aacute;s de 3 gif...",
               type: "warning",
               position: "center"
    });
       return false;
    }
    if (bloking['user_'+tabsel]) {
		notif({
               msg: "<b>Opss</b> *** Tienes bloqueado al usuario...",
               type: "warning",
               position: "center"
    });
        return false;
    }
    if (msg=='' || $('#tx-mess').attr('disabled')) return false;
    write_msg(yo,tabsel,'msg',escape(msg),format,unique);
    $('#tx-mess').val('');
    cliente.init = 0;
    cmd.add({act:'message',from:tabsel,msg:escape(msg),ap:unique,format:format},1);
}

/////////////////////////////////////////////////////////////////////

alertify.YoutubeDialog || alertify.dialog('YoutubeDialog',function(){
    var iframe;
    return {
        // dialog constructor function, this will be called when the user calls alertify.YoutubeDialog(videoId)
        main:function(videoId){
            //set the videoId setting and return current instance for chaining.
            return this.set({ 
                'videoId': videoId
            });
        },
        // we only want to override two options (padding and overflow).
        setup:function(){
            return {
                options:{
                    //disable both padding and overflow control.
                    padding : !1,
                    overflow: !1,
                }
            };
        },
        // This will be called once the DOM is ready and will never be invoked again.
        // Here we create the iframe to embed the video.
        build:function(){           
            // create the iframe element
            iframe = document.createElement('iframe');
            iframe.frameBorder = "no";
            iframe.width = "100%";
            iframe.height = "100%";
            // add it to the dialog
            this.elements.content.appendChild(iframe);

            //give the dialog initial height (half the screen height).
            this.elements.body.style.minHeight = screen.height * .5 + 'px';
        },
        // dialog custom settings
        settings:{
            videoId:undefined
        },
        // listen and respond to changes in dialog settings.
        settingUpdated:function(key, oldValue, newValue){
            switch(key){
               case 'videoId':
                    iframe.src = "https://www.youtube.com/embed/" + newValue + "?enablejsapi=1";
                break;   
            }
        },
        // listen to internal dialog events.
        hooks:{
            // triggered when the dialog is closed, this is seperate from user defined onclose
            onclose: function(){
                iframe.contentWindow.postMessage('{"event":"command","func":"pauseVideo","args":""}','*');
            },
            // triggered when a dialog option gets update.
            // warning! this will not be triggered for settings updates.
            onupdate: function(option,oldValue, newValue){
                switch(option){
                    case 'resizable':
                        if(newValue){
                            this.elements.content.removeAttribute('style');
                            iframe && iframe.removeAttribute('style');
                        }else{
                            this.elements.content.style.minHeight = 'inherit';
                            iframe && (iframe.style.minHeight = 'inherit');
                        }
                    break;    
                }    
            }
        }
    };
});





//////////////////////////////////////////////////////////////////////////
function sendvideo() {     
		  var urlvideo=document.getElementById('texturl').value;
	      var video, results, thumburltube;
		 if (urlvideo==''){
			 notif({
               msg: "<b>Opss</b> *** El campo video no puede estar en blanco...",
               type: "warning",
               position: "center"
        });
		return false;
		 }
       results = urlvideo.match('[\\?&]v=([^&#]*)');
       video   = (results === null) ? urlvideo : results[1];
       thumburltube = 'https://img.youtube.com/vi/'+video+ '/'+'0.jpg';
       
	 cmd.add({act:'send_youtube',url:video,imagen:thumburltube,to:tabsel},1);
	
	   $('#texturl').val('');
}

function length30(w) {
    var prt=w.split(' ');
    for(var t=0;t<prt.length;++t) {
        if (prt[t].length>30) {
            prt[t]=prt[t].substr(0,30)+"...";
        }
    }
return prt.join(' ');
}

var bwords = [];

function badwords(w) {
	var pt = w.split(' ');
    for (t in pt) {
        for (bw in bwords) {
            txt=pt[t];
            txt=txt.replace(new RegExp(bwords[bw],'gi'),'');
            if (txt!=pt[t]) {
                pt[t]='(...)';
				notif({
                 msg: "<b>Modera tu vocabulario ",
                 type: "error",
				 position: "center"
              });
			    malapalabra();   
            }
        }
    }
    return pt.join(' ');
}

function unescape2(w) {
    w=unescape(w);
    w=w.replace(/</g,'&lt;');
    w=w.replace(/>/g,'&gt;');
    return w;
}


function send_youtube(fr,to,tp,url,imagen,format,ap,thumb) { /* escritor|receptor|tipo|texto|formato|llegada */
    switch(tp) {
       case "youtube":
			if(!$('div.user[user-id="' + fr + '"]').get(0)) return !1;
		
				var nick = get(fr, "nick");
			
var ret = '<div class="app-item><div class="app-item-avatar"></div><div class="app-item-msg">*** <b>'+nick+'</b> Youtube <p> </p><img onclick=(alertify.YoutubeDialog("'+url+'").set({frameless:false})); src="'+imagen+'" class="img-thumbnail" width="200" height="180"></div></div>';
		  //var ret = '<img class="circle" src="'+thumburltube+'" id="'+video+'"onclick=(alertify.YoutubeDialog("'+video+'").set({frameless:false}));> </img>';

			  
			  			  
			  
			  
		 $('#zone-boddy div[zone-id="' + to + '"]').append(ret);
		 
		 
		 
		 
		 
		
			
			break;
			
			}
    if (tabsel == to) maxscroll();
	}
	
function write_msg(fr,to,tp,message,format,ap,thumb,info,bot) {
    switch(tp) {
       case "msg":
			if(!$('div.user[user-id="' + fr + '"]').get(0)) return !1;
			if(to == yo) {
				var priv = $('div.user[user-id="' + fr + '"]').attr("user-priv");
				if(!$('#zone-header li[zone="' + fr + '"]').get(0) && 1 == nopv && 32 != (32 & priv)) return cmd.add({
					act: "nopv",
					to: fr
				}, 1), !1;
				if(bloking["user_" + fr] && 32 != (32 & priv)) return cmd.add({
					act: "matate",
					to: fr
				}, 1), !1;
				if($('#zone-header li[zone="' + fr + '"]').get(0) || pv(fr), to = fr, tabsel != to) {
					play("notify");
					var cn = parseInt($("#e" + fr).html());
					$("#e" + fr).html(cn + 1).show(), favtotal++, favicon.badge(favtotal)
				}
			}
			
			/* no veo sus mensajes en la sala si lo bloquie */
			if(bloking["user_" + fr]) return !1;
			$(".wtin" + fr).get(0) && ($(".wtin" + fr).remove(), $('ul#zone-header li[zone="' + fr + '"]').hasClass("escribiendo") && $('ul#zone-header li[zone="' + fr + '"]').removeClass("escribiendo"));
			var nick = get(fr, "nick"),
				thumb = get(fr, "avatar"),
				thumb2 = get(fr, "av-2"),
				unique = nick == soy ? '<span class="send" id="u_' + ap + '">»</span>' : "»",
				cls = [];
			if("1" == format.substr(0, 1) && cls.push("bold"), "1" == format.substr(1, 1) && cls.push("italic"), "1" == format.substr(2, 1) && cls.push("unline"), message = unescape2(message), -1 != message.indexOf(soy, 0)) {
				notifications(nick + " te ha mencionado", message, get(fr, "av-1"));
				for(var r = "", t = 0; t < soy.length; ++t) r += '<b class="tx' + parseInt(9 * Math.random() + 1) + '">' + soy.substr(t, 1) + "</b>";
				message = message.replace(soy, "[" + r + "]"), play("menc"); 
                if (tabsel != to) {
                notify('CyberOne',nick+' te ha mencionado en la sala publica...'); 
                } 
            
            }
			
			
			if (to==0) {
                var ex=$('#x'+fr).get(0);
                var ax = '<a href="'+thumb2+'" class="zoom"><img src="'+thumb+'" class="img-circle" width="22" height="22"></a>';
                if(ex==null){
                $('#float-mnu2').append('<span title="'+nick+'" time="'+$.now()+'" class="uactive" id="x'+fr+'">'+ax+'</span>');
                }else{
                $(ex).attr('time',$.now());
                }
            }
			
			/*var emojis*/
			for(var t in emots) {
				var re = new RegExp(t, "gi");
				re.test(message) && (message = message.replace(re, '<img src="' + XC.url('assets/img/emot/i' + emots[t] + '.gif') + '" class="isgif" />'))
			}
			/*var emojis2*/
			for(var t in emojis) {
				var re = new RegExp(t, "gi");
				re.test(message) && (message = message.replace(re, '<img src="' + XC.url('assets/img/emojis/i' + emojis[t] + '.png') + '" class="ispngemojis" />'))
			}
			/*var stickers*/
			for(var t in sticks) {
				var re = new RegExp(t, "gi");
				re.test(message) && (message = message.replace(re, '<img src="' + XC.url('assets/img/stick/i' + sticks[t] + '.gif') + '" class="isgifsticks" width="120" height="120" />'))
}
			var group = get(fr, "grupo"),
				group_title = groups[group];
			if("Webmaster" != group_title && "Admin" != group_title && "Sub-Admin" != group_title && "Supervisor" != group_title && "Operador" != group_title && "Asistente" != group_title || 0 != to) 
				var badge = "";
			else var badge = '&nbsp;<span class="badge bg' + group + '">' + group_title + "</span>";
			// El formato original se envia sin cambios; solo se adapta al pintarlo.
			var colorAttributes = window.XCMessageColors ? window.XCMessageColors.attributes(format.substr(3, 7)) : '';
			var ret = '<div class="app-item animated fadeIn" user="' + nick + '" time="' + $.now() + '"><div class="app-item-avatar"><a class="zoom" href="' + thumb2 + '"><img src="' + thumb + '" class="img-circle" width="44" height="42"></a></div><div class="app-item-msg"><nick class="stt' + group + '" onclick="mention(\'' + nick + "');\">" + nick + "</nick>" + badge + "<time>" + hora() + "</time><p>" + unique + ' <span class="xc-message-text ' + cls.join(" ") + '"' + colorAttributes + '>' + message + "</span></p></div></div>",
				last = $('#zone-boddy div[zone-id="' + to + '"]').attr("last") || null;
			if(null == last) $('#zone-boddy div[zone-id="' + to + '"]').attr({
				last: nick
			}), $('#zone-boddy div[zone-id="' + to + '"]').append(ret);
			else if(last != nick) $('#zone-boddy div[zone-id="' + to + '"]').attr({
				last: nick
			}), $('#zone-boddy div[zone-id="' + to + '"]').append(ret);
			else {
				var time = $('#zone-boddy div[zone-id="' + to + '"] div.app-item').last().attr("time");
				parseInt(time) > $.now() - 6e4 ? $('#zone-boddy div[zone-id="' + to + '"] div.app-item-msg').last().append("<p>" + unique + ' <span class="xc-message-text ' + cls.join(" ") + '"' + colorAttributes + '>' + message + "</span></p>") : $('#zone-boddy div[zone-id="' + to + '"]').append(ret)
			}
			break;
			case 'del_thumb_us':
            var w = $('div.user[user-id="'+fr+'"]').attr('data').split('\|');
            w[4]=message;
            online(w[0],w[1],w[2],w[3],w[4],w[5],w[6],w[7],w[8],w[9],w[10],w[11],w[12]);
		    if (id=yo) {
            $('#thumb_sess').val(sess);
            }
        break;	
        case 'share':
            /* revizar que esta online */
            if (!$('div.user[user-id="'+fr+'"]').get(0)) 
            {
                return false;
            }
            if (to == yo) {
                var nick = get(fr, 'nick');
                var ret = '<div class="app-item '+format+'"><div class="app-item-avatar"></div><div class="app-item-msg">*** <b>'+nick+'</b> comparte el fichero <a onclick="downfile(\''+message+'\','+fr+',1);" data-toggle="tooltip" data-original-title="Clic para descargar">'+message+'</a><p> </p><img src="'+XC.url('storage/public/files/')+fr+'/'+message+'.tmp" class="f-zoom img-thumbnail" width="200" height="180"></div></div>';
            }else{ 
				var nick = get(fr, 'nick');	
                var ret = '<div class="app-item '+format+'"><div class="app-item-avatar"></div><div class="app-item-msg">*** <b>'+nick+'</b> comparte el fichero <a onclick="downfile(\''+message+'\','+fr+',1);" data-toggle="tooltip" data-original-title="Clic para descargar">'+message+'</a><p> </p><img src="'+XC.url('storage/public/files/')+fr+'/'+message+'.tmp" class="f-zoom img-thumbnail" width="200" height="180"></div></div>';
            }
            if (to == yo) 
            {
                var priv = $('div.user[user-id="'+fr+'"]').attr('user-priv');
                
                if (!$('#zone-header li[zone="'+fr+'"]').get(0) && nopv==true && (priv&128)!=128) 
                {
                    cmd.add({
                        act:'nopv',
                        to:fr
                    },1);
                    return false;
                }

                if (bloking['user_'+fr] && (priv&128)!=128) {
                     cmd.add({
                        act:'matate',
                        to:fr
                    },1);
                    return false;
                }

                if (!$('#zone-header li[zone="'+fr+'"]').get(0)) 
                {
                    pv(fr);
                }
                to = fr;
                if (tabsel != to) {
                    play("notify");
                    var cn = parseInt($('#e'+fr).html());
                    $('#e'+fr).html(cn+1).show();
                    favtotal++;
                    favicon.badge(favtotal);
                }
            }

            $('#zone-boddy div[zone-id="'+to+'"]').append(ret);
            run_tooltip();
        break;
		    case 'share_voice':
            /* revizar que esta online */
            if (!$('div.user[user-id="'+fr+'"]').get(0)) 
            {
                return false;
            }
            if (to == yo) {
            	      
                var nick = get(fr, 'nick');  
                var group = get(fr, "grupo"),
                thumb = get(fr, "avatar"),
				thumb2 = get(fr, "av-2"),
				group_title = groups[group];
				var unique = nick == soy ? '<span class="send" id="u_' + ap + '">�</span>' : "�",
				cls = [];
				if("1" == format.substr(0, 1) && cls.push("bold"), "1" == format.substr(1, 1) && cls.push("italic"), "1" == format.substr(2, 1) && cls.push("unline"), message = unescape2(message), -1 != message.indexOf(soy, 0)) {
				for(var r = "", t = 0; t < soy.length; ++t) r += '<b class="tx' + parseInt(9 * Math.random() + 1) + '">' + soy.substr(t, 1) + "</b>";}
				if("Webmaster" != group_title && "Admin" != group_title && "Sub-Admin" != group_title && "Supervisor" != group_title && "Operador" != group_title && "Asistente" != group_title || 0 != to) 
				var badge = "";
			else var badge = '&nbsp;<span class="badge bg' + group + '">' + group_title + "</span>";          
                var ret = '<div class="app-item animated fadeIn" user="'+nick+'" time="'+$.now()+'"><div class="app-item-avatar"><a class="zoom" href="' + thumb2 + '"><img src="' + thumb + '" class="img-circle" width="44" height="42"></a></div><div class="app-item-msg"><nick class="stt' + group + '">'+nick+'</nick>' + badge + '<time>' + hora() + '</time><p><audio controls="" src="'+XC.url('storage/public/voice/')+message+'"></audio></p></div></div>';
            }else{             
				var nick = get(fr, 'nick');	
			    var group = get(fr, "grupo"),
                thumb = get(fr, "avatar"),
				thumb2 = get(fr, "av-2"),
				group_title = groups[group];
				var unique = nick == soy ? '<span class="send" id="u_' + ap + '">�</span>' : "�",
				cls = [];
				if("1" == format.substr(0, 1) && cls.push("bold"), "1" == format.substr(1, 1) && cls.push("italic"), "1" == format.substr(2, 1) && cls.push("unline"), message = unescape2(message), -1 != message.indexOf(soy, 0)) {
				for(var r = "", t = 0; t < soy.length; ++t) r += '<b class="tx' + parseInt(9 * Math.random() + 1) + '">' + soy.substr(t, 1) + "</b>";}
				if("Webmaster" != group_title && "Admin" != group_title && "Sub-Admin" != group_title && "Supervisor" != group_title && "Operador" != group_title && "Asistente" != group_title || 0 != to) 
				var badge = "";
			else var badge = '&nbsp;<span class="badge bg' + group + '">' + group_title + "</span>";
                var ret = '<div class="app-item animated fadeIn" user="'+nick+'" time="'+$.now()+'"><div class="app-item-avatar"><a class="zoom" href="' + thumb2 + '"><img src="' + thumb + '" class="img-circle" width="44" height="42"></a></div><div class="app-item-msg"><nick class="stt' + group + '">'+nick+'</nick>' + badge + '<time>' + hora() + '</time><p><audio controls="" src="'+XC.url('storage/public/voice/')+message+'"></audio></p></div></div>';
            }
            if (to == yo) 
            {
                var priv = $('div.user[user-id="'+fr+'"]').attr('user-priv');
                
                if (!$('#zone-header li[zone="'+fr+'"]').get(0) && nopv==true && (priv&128)!=128) 
                {
                    cmd.add({
                        act:'nopv',
                        to:fr
                    },1);
                    return false;
                }

                if (bloking['user_'+fr] && (priv&128)!=128) {
                     cmd.add({
                        act:'matate',
                        to:fr
                    },1);
                    return false;
                }

                if (!$('#zone-header li[zone="'+fr+'"]').get(0)) 
                {
                    pv(fr);
                }
                to = fr;
                if (tabsel != to) {
                    play("notify");
                    var cn = parseInt($('#e'+fr).html());
                    $('#e'+fr).html(cn+1).show();
                    favtotal++;
                    favicon.badge(favtotal);
                }
            }

            $('#zone-boddy div[zone-id="'+to+'"]').append(ret);
            run_tooltip();
        break;
			case 'share_captura':
            /* revizar que esta online */
            if (!$('div.user[user-id="'+fr+'"]').get(0)) 
            {
                return false;
            }
            if (to == yo) {
                var nick = get(fr, 'nick');
                var ret = '<div class="app-item '+format+'"><div class="app-item-avatar"></div><div class="app-item-msg">*** <b>'+nick+'</b> comparte el fichero <a onclick="downfile(\''+message+'\','+fr+',1);" data-toggle="tooltip" data-original-title="Clic para descargar">'+message+'</a><p> </p><a href="src?cam='+fr+'/'+message+'" class="file-zoom zoom"><img src="src?cam='+fr+'/'+message+'" class="file-zoom2 img-thumbnail" width="200" height="180"></a></div></div>';
            }else{ 
				var nick = get(fr, 'nick');	
                var ret = '<div class="app-item '+format+'"><div class="app-item-avatar"></div><div class="app-item-msg">*** <b>'+nick+'</b> comparte el fichero <a onclick="downfile(\''+message+'\','+fr+',1);" data-toggle="tooltip" data-original-title="Clic para descargar">'+message+'</a><p> </p><a href="src?cam='+fr+'/'+message+'" class="file-zoom zoom"><img src="src?cam='+fr+'/'+message+'" class="file-zoom2 img-thumbnail" width="200" height="180"></a></div></div>';
            }
            if (to == yo) 
            {
                var priv = $('div.user[user-id="'+fr+'"]').attr('user-priv');
                
                if (!$('#zone-header li[zone="'+fr+'"]').get(0) && nopv==true && (priv&128)!=128) 
                {
                    cmd.add({
                        act:'nopv',
                        to:fr
                    },1);
                    return false;
                }

                if (bloking['user_'+fr] && (priv&128)!=128) {
                     cmd.add({
                        act:'matate',
                        to:fr
                    },1);
                    return false;
                }

                if (!$('#zone-header li[zone="'+fr+'"]').get(0)) 
                {
                    pv(fr);
                }
                to = fr;
                if (tabsel != to) {
                    play("notify");
                    var cn = parseInt($('#e'+fr).html());
                    $('#e'+fr).html(cn+1).show();
                    favtotal++;
                    favicon.badge(favtotal);
                }
            }

            $('#zone-boddy div[zone-id="'+to+'"]').append(ret);
            run_tooltip();
        break;
        case 'sys':
            if (to == yo) {
                to = fr;
            }
            var clase = (format!=null)?format:'';
            var ret = '<div class="app-item '+clase+'"><div class="app-item-avatar"></div><div class="app-item-msg">'+message+'</div></div>';
            $('#zone-boddy div[zone-id="'+to+'"]').append(ret);
        break;
		case "aviso":
			var ret = '<div class="app-item" style="margin-left:50px;"><div class="alert alert-info" style="margin-bottom:0px">' + unescape2(message) + "</div></div>";
			$('#zone-boddy div[zone-id="' + to + '"]').append(ret);
			break;
		case 'anuncio':    
            var nick = get(fr, 'nick');  
                var group = get(fr, "grupo"),
                thumb = get(fr, "avatar"),
				thumb2 = get(fr, "av-2"),
				group_title = groups[group];
       
            if("Webmaster" != group_title && "Admin" != group_title && "Sub-Admin" != group_title && "Supervisor" != group_title && "Operador" != group_title && "Asistente" != group_title || 0 != to) 
				var badge = "";
			else var badge = '&nbsp;<span class="badge bg' + group + '">' + group_title + "</span>";
            var ret = '<div class="app-item animated fadeIn" user="'+nick+'" time="'+$.now()+'"><div class="app-item-avatar"><a class="zoom" href="' + thumb2 + '"><img src="' + thumb + '" class="img-circle" width="44" height="42"></a></div><div class="app-item-msg"><nick class="stt' + group + '">'+nick+'</nick>' + badge + '<time>' + hora() + '</time><p><div class="anunciacion">'+message+'</div></p></div></div>';
            $('#zone-boddy div[zone-id="'+to+'"]').append(ret);
			play("menc");
        break;
		case 'oficial':    
            var nick = get(fr, 'nick');  
                var group = get(fr, "grupo"),
                thumb = get(fr, "avatar"),
				thumb2 = get(fr, "av-2"),
				group_title = groups[group];
       
            if("Webmaster" != group_title && "Admin" != group_title && "Sub-Admin" != group_title && "Supervisor" != group_title && "Operador" != group_title && "Asistente" != group_title || 0 != to) 
				var badge = "";
			else var badge = '&nbsp;<span class="badge bg' + group + '">' + group_title + "</span>";
            var ret = '<div class="app-item animated fadeIn" user="'+nick+'" time="'+$.now()+'"><div class="app-item-avatar"><a class="zoom" href="' + thumb2 + '"><img src="' + thumb + '" class="img-circle" width="44" height="42"></a></div><div class="app-item-msg"><nick class="stt' + group + '">'+nick+'</nick>' + badge + '<time>' + hora() + '</time><p><div class="oficializacion">'+message+'</div></p></div></div>';
            $('#zone-boddy div[zone-id="'+to+'"]').append(ret);
			play("menc");
            break;
			case "banner":
			var ret = '<div class="app-item animated fadeIn" user="'+bot+'" time="'+$.now()+'"><div class="app-item-avatar"><img src="'+XC.url('assets/img/bot.png')+'" class="rounded" width="50" height="50"></a></div><nick style="left: 51px;position: relative;" class="stt16"> '+ bot +'</nick><br><b class="bot" style="left: 53px;position: relative;">'+info+':</b><b style="left: 51px;position: relative;"></b><div class="app-item-msg"><img src="'+XC.url('storage/public/banners/')+message+'" class="img-responsive img-thumbnail" style="min-width:100%;"></div></div>';
			$('#zone-boddy div[zone-id="' + to + '"]').append(ret)
			play("menc");
	        break;
			case 'bot':    
            if (to == yo) {
                to = fr;
            }
            var clase = (format!=null)?format:'';
            var ret = '<div class="app-item animated fadeIn" user="'+bot+'" time="'+$.now()+'"><div class="app-item-avatar"><img src="'+XC.url('assets/img/bot.png')+'" class="rounded" width="50" height="50"></a></div><nick style="left: 51px;position: relative;" class="stt16"> '+bot+'</nick><br><b class="bot" style="left: 53px;position: relative;">'+info+':</b><b style="left: 51px;position: relative;"></b><div class="app-item-msg"><div class=\"bot1\">'+message+'</div></div></div>';
            $('#zone-boddy div[zone-id="'+fr+'"]').append(ret);
            play("menc");
        break;    
		case 'chiste':    
            if (to == yo) {
                to = fr;
            }
            var clase = (format!=null)?format:'';
            var ret = '<div class="app-item animated fadeIn" user="'+bot+'" time="'+$.now()+'"><div class="app-item-avatar"><img src="'+XC.url('assets/img/bot.png')+'" class="rounded" width="50" height="50"></a></div><nick style="left: 51px;position: relative;" class="stt16">'+bot+'</nick><br><b class="chiste1" style="left: 53px;position: relative;"></b><b style="left: 51px;position: relative;"></b><div class="app-item-msg"><div class=\"chiste\">'+message+'</div></div></div>';
            $('#zone-boddy div[zone-id="'+fr+'"]').append(ret);
            play("menc");
        break;       
		case 'mudo':    
            if (to == yo) {
                to = fr;
            }
            var clase = (format!=null)?format:'';
            var ret = '<div class="app-item animated fadeIn" user="Sistema" time="'+$.now()+'"><div class="app-item-avatar"><img src="'+XC.url('assets/img/bot.png')+'" class="rounded" width="50" height="50"></a></div><nick style="left: 51px;position: relative;" class="stt16">Sistema</nick><br><b class="mudo" style="left: 53px;position: relative;"></b><b style="left: 51px;position: relative;"></b><div class="app-item-msg"><div class=\"bot1\">'+message+'</div></div></div>';
            $('#zone-boddy div[zone-id="'+fr+'"]').append(ret);
        break;
        case 'cmdnotfound':    
            if (to == yo) {
                to = fr;
            }
            var clase = (format!=null)?format:'';
            var ret = '<div class="app-item animated fadeIn" user="'+bot+'" time="'+$.now()+'"><div class="app-item-avatar"><img src="'+XC.url('assets/img/bot.png')+'" class="rounded" width="50" height="50"></a></div><nick style="left: 51px;position: relative;" class="stt16">'+bot+'</nick><br><b class="bot" style="left: 53px;position: relative;">Upss tenemos un problema!</b><b style="left: 51px;position: relative;"></b><div class="app-item-msg"><div class=\"bot1\">Operador el comando elegido no se encuentra!</div></div></div>';
            $('#zone-boddy div[zone-id="'+fr+'"]').append(ret);            
        break;
    }
    if ($('div[zone-id="'+to+'"]').find('div.app-item').length>100) {
        var c=0;
        $('div[zone-id="'+to+'"]').find('div.app-item').each(function(){
            c++;
            if (c>10)return false;  
            else $(this).remove();                      
        });
    }
    if (tabsel == to) maxscroll();
}

function nopv_acept(fr,to) {
    write_msg(fr,to,'sys','*** No acepta mensajes privados...','system');
			notif({
               msg: "<b>Opss</b> *** No acepta mensajes privados...",
               type: "warning",
               position: "center"
    });
}

function matate(fr,to) {
				notif({
               msg: "<b>Opss</b> *** El usuario te tiene bloqueado...",
               type: "error",
               position: "center"
    });

}

function maxscroll() {
    var o = $('#zone-boddy').get(0);
    return o.scrollTop=o.scrollHeight;
}

function checkactive() {
	var now = $.now();
	if($(".uactive").each(function() {
			parseInt($(this).attr("time")) < now - 3e5 && $(this).remove()
		}), $(".item-notify").each(function() {
			parseInt($(this).attr("time")) < now - 6e5 && $(this).remove()
		}), 0 == $(".notifications li").length) {
		$(".notifications").attr("notify", 0);
		var maxnoti = '<li style="padding-bottom: 10px;padding-top: 10px;"><div style="text-align: center"><i class="icofont-bell-alt"></i>No hay notificaciones</div></li>';
		$(".notifications").append(maxnoti), $(".count-notify").html(0).addClass("hidden")
	}
}

function play(w) {
    if (sound==false) return false;
    var j = {
        'notify':'notify',
        'menc':'menc',
        'login':'login',
        'logout':'logout',
        'write':'write',
        'close':'close',
        'open':'open',
		'expulsar':'expulsar'
    };
    return $('#sound').html('<audio autoplay="autoplay"><source src="'+XC.url('assets/sound/')+j[w]+'.mp3"  type="audio/mp3"></audio>');
}

function hora() {
    var ttim = new Date();
    var mins = ttim.getMinutes();
    var mm = " am";
    var ho = ttim.getHours();
    if (ho > 11) mm = " pm";
    if (ho > 12) ho = ho - 12;
    if (ho == 0) ho = 1;
    return ho + ":" + ((mins >= 10) ? mins : '0' + mins) + mm;
}

function getfmt() {
    var ret = '';
    $('.btn-format').each(function(){
        if ($(this).is('button')) ret+=($(this).attr('aria-pressed')=='true')?'1':'0';
        else if($(this).is('input')) ret+=$(this).val();
    });
    return ret;
}

function mention(w) {
    var ms=$('#tx-mess').val();
    var cc = contchar(ms,w);
    if (cc>2) return $('#tx-mess').focus();
    ms+=(ms=='')?w+' ':' '+w+' ';
    $('#tx-mess').val(ms).focus();
}

function notificationdesktop() {
    if (window.Notification) {
        Notification.requestPermission();
    }
}

function notify(title,message, thumb) {
    var notify;
        notify = new Notification(title,{
            body: message,
            icon: thumb,
            tag: Math.ceil(Math.random()*20).toString()
        });
    return true;
}

function notifications(title, content, avatar) {
	var notify = '<li class="item-notify" time="' + $.now() + '"><img class="img-circle" src="' + avatar + '" width="44" height="42"><div class="information"><span>' + title + "<time>" + hora() + "</time></span><p>" + content + "</p></div></li>",
		count = parseInt($(".count-notify").html());
	0 == $(".notifications").attr("notify") ? ($(".notifications").attr("notify", 1), $(".notifications").html(""), $(".notifications").append(notify)) : 0 == $(".notifications li").length ? $(".notifications").append(notify) : $(".notifications").find("li:first-child").before(notify), $(".count-notify").html(count + 1), $(".count-notify").is(":visible") || $(".count-notify").removeClass("hidden")
}

function shownotify() {
	$(".count-notify").html(0).addClass("hidden")
}

var emots = { ':0:': 0, ':1:': 1, ':2:': 2, ':3:': 3, ':4:': 4, ':5:': 5, ':6:': 6, ':7:': 7, ':8:': 8, ':9:': 9, ':10:': 10, ':11:': 11, ':12:': 12, ':13:': 13, ':14:': 14, ':15:': 15, ':16:': 16, ':17:': 17, ':18:': 18, ':19:': 19, ':20:': 20, ':21:': 21, ':22:': 22, ':23:': 23, ':24:': 24, ':25:': 25, ':26:': 26, ':27:': 27, ':28:': 28, ':29:': 29, ':30:': 30, ':31:': 31, ':32:': 32, ':33:': 33, ':34:': 34, ':35:': 35, ':36:': 36, ':37:': 37, ':38:': 38, ':39:': 39, ':40:': 40, ':41:': 41, ':42:': 42, ':43:': 43, ':44:': 44, ':45:': 45, ':46:': 46, ':47:': 47, ':48:': 48, ':49:': 49, ':50:': 50, ':51:': 51, ':52:': 52, ':53:': 53, ':54:': 54, ':55:': 55, ':56:': 56, ':57:': 57, ':58:': 58, ':59:': 59, ':60:': 60, ':61:': 61, ':62:': 62, ':63:': 63, ':64:': 64, ':65:': 65, ':66:': 66, ':67:': 67, ':68:': 68, ':69:': 69, ':70:': 70, ':71:': 71, ':72:': 72, ':73:': 73, ':74:': 74, ':75:': 75, ':76:': 76, ':77:': 77};
var sticks = { ':100:': 100,':101:': 101, ':102:': 102, ':103:': 103, ':104:': 104, ':105:': 105, ':106:': 106, ':107:': 107, ':108:': 108, ':109:': 109, ':110:': 110, ':111:': 111, ':112:': 112, ':113:': 113, ':114:': 114, ':115:': 115, ':116:': 116, ':117:': 117, ':118:': 118, ':119:': 119, ':120:': 120, ':121:': 121, ':122:': 122, ':123:': 123, ':124:': 124, ':125:': 125, ':126:': 126, ':127:': 127, ':128:': 128, ':129:': 129, ':130:': 130, ':131:': 131, ':132:': 132, ':133:': 133, ':134:': 134, ':135:': 135, ':136:': 136, ':137:': 137, ':138:': 138, ':139:': 139,':140:': 140, ':141:': 141, ':142:': 142, ':143:': 143, ':144:': 144, ':145:': 145, ':146:': 146, ':147:': 147, ':148:': 148, ':149:': 149, ':150:': 150, ':151:': 151, ':152:': 152, ':153:': 153, ':154:': 154, ':155:': 155};
/*emoticonos azules*/
var emojis = { ':160:': 160, ':161:': 161, ':162:': 162, ':163:': 163, ':164:': 164, ':165:': 165, ':166:': 166, ':167:': 167, ':168:': 168, ':169:': 169, ':170:': 170, ':171:': 171, ':172:': 172, ':173:': 173, ':174:': 174, ':175:': 175, ':176:': 176, ':177:': 177, ':178:': 178, ':179:': 179, ':180:': 180, ':181:': 181, ':182:': 182, ':183:': 183, ':184:': 184, ':185:': 185, ':186:': 186, ':187:': 187, ':188:': 188, ':189:': 189, ':190:': 190, ':191:': 191, ':192:': 192, ':193:': 193, ':194:': 194, ':195:': 195, ':196:': 196, ':197:': 197, ':198:': 198, ':199:': 199, ':200:': 200, ':201:': 201, ':202:': 202, ':203:': 203, ':204:': 204, ':205:': 205, ':206:': 206, ':207:': 207, ':208:': 208, ':209:': 209, ':210:': 210, ':211:': 211, ':212:': 212, ':213:': 213, ':214:': 214, ':215:': 215, ':216:': 216, ':217:': 217, ':218:': 218, ':219:': 219, ':220:': 220, ':221:': 221, ':222:': 222, ':223:': 223, ':224:': 224, ':225:': 225, ':226:': 226, ':227:': 227, ':228:': 228, ':229:': 229, ':230:': 230, ':231:': 231, ':323:': 232};

function create_emot() {
    var r = '<ul class="list-inline list-unstyled" style="margin-left:0px;">';
    if ($(window).width() < 768) {
        for (var t = 0; t < 77; ++t) {
            r += '<li class="selemot" onclick="select_emot(' + t + ');" style="margin-left:0px;">' +
                 '<img src="' + XC.url('assets/img/emot/i' + t + '.gif') + '" width="27" height="27" />' +
                 '</li>';
        }
        r += '</ul>';
        return r;
    }
    for (var t = 0; t < 77; ++t) {
        r += '<li class="selemot" onclick="select_emot(' + t + ');" style="margin-left:0px;">' +
             '<img src="' + XC.url('assets/img/emot/i' + t + '.gif') + '" width="38" height="38" />' +
             '</li>';
    }
    r += '</ul>';
    return r;
}

function create_emojis() {
    var r = '<ul class="list-inline list-unstyled" style="margin-left:0px;">';
    if ($(window).width() < 768) {
        for (var t = 160; t < 232; ++t) {
            r += '<li class="selemot" onclick="select_emojis(' + t + ');" style="margin-left:0px;">' +
                 '<img src="' + XC.url('assets/img/emojis/i' + t + '.png') + '" width="27" height="27" />' +
                 '</li>';
        }
        r += '</ul>';
        return r;
    }
    for (var t = 160; t < 232; ++t) {
        r += '<li class="selemot" onclick="select_emojis(' + t + ');" style="margin-left:0px;">' +
             '<img src="' + XC.url('assets/img/emojis/i' + t + '.png') + '" width="38" height="38" />' +
             '</li>';
    }
    r += '</ul>';
    return r;
}

function create_stick() {
    var r = '<ul class="list-inline list-unstyled" style="margin-left:0px;">';
    if ($(window).width() < 768) {
        for (var t = 100; t < 155; ++t) {
            r += '<li class="selemot" onclick="select_stick(' + t + ');" style="margin-left:0px;">' +
                 '<img src="' + XC.url('assets/img/stick/i' + t + '.gif') + '" width="27" height="27" />' +
                 '</li>';
        }
        r += '</ul>';
        return r;
    }
    for (var t = 100; t < 155; ++t) {
        r += '<li class="selemot" onclick="select_stick(' + t + ');" style="margin-left:0px;">' +
             '<img src="' + XC.url('assets/img/stick/i' + t + '.gif') + '" width="38" height="38" />' +
             '</li>';
    }
    r += '</ul>';
    return r;
}

function select_emot(w) {
    return $('#tx-mess').val($.trim($('#tx-mess').val()+" :"+w+":")).focus();
}

function select_emojis(w) {
    return $('#tx-mess').val($.trim($('#tx-mess').val()+" :"+w+":")).focus();
}

function select_stick(w) {
    return $('#tx-mess').val($.trim($('#tx-mess').val()+" :"+w+":")).focus();
}

function uniqueid(m) {
    var r='';
    for (var t=0;t<m;++t){
        var w=Math.random()*16;
        r+=parseInt(w,10).toString(16).toUpperCase();
    }
    return r;
}

/*function show_transf_mess() {
	$("#transf_us").html(""), $("#transf_msg").val(""), $("#submit_transf").prop("disabled", !1), $("#submit_transf").data("text") && $("#submit_transf").html($("#submit_transf").data("text"));
	var opt = '<option disabled="" value="0" selected="">Seleccionar usuario</option>';
	for(var u in us_transf) opt += '<option value="' + us_transf[u] + '">' + get(us_transf[u], "nick") + "</option>";
	$("#transf_us").append(opt)
}*/

function stars_html(t,s) {
    var ret='';
    for (var i=0; i<t; i++) {
        if (s=='m') ret+='<i class="icofont-star-shape"></i>';
        else ret+='<i class="icofont-heart"></i>';
    }
    return ret;
}
function enter(id,nick,sexo,edad,avatar,grupo,estrellas,status,ip,mensajes,priv,mudo,localice,firma, nav, platform, friends) {  
	online(id,nick,sexo,edad,avatar,grupo,estrellas,status,ip,mensajes,priv,mudo,localice,1);
	
    var myip = '';
	var ipus=long2ip(ip);
    var sex = (sexo=='m')?'<i class="icofont-user-male"></i>':'<i class="icofont-user-female"></i>';
    if ((prv&1)==1) myip='- [<i class="icofont-location-pin"></I> '+long2ip(ip)+']';
    if (firma) {
        var fr = '<div style="margin-top:5px;border-radius: 30px;" class="alert alert-info text-center">“<a>'+unescape(firma)+'”</div></a>';
    }else{
        var fr = '';
    }
    if (id==yo) {
        $('#tx-firma').val(unescape(firma));
    }
	
		
 var ms = '<div style="border-radius: 30px;" class="alert-info">*** Entra: '+sex+' <nick class="stt'+grupo+'" onclick="mention(\''+nick+'\');"><img src="'+get(id,'avatar')+'" class="img-circle" width="26" height="26"> '+nick+' </a></nick> - ['+groups[grupo]+'] - <i class="icofont-speech-comments"></i> <a>'+mensajes+'</a> - <i class="icofont-users-alt-4"></i> <a>'+friends+'</a> - <i class="icofont-world"></i> <a>'+country(localice)+' <label class="fl_'+cou(localice)+'"></label></a> <a>'+myip + '</a> - <i class="icofont-monitor"></i> <a>' + platform + '</a> - <i class="icofont-globe"></i> <a>' + nav + '</div>'+fr+"</a>";
    write_msg(0,0,'sys',ms);
    var ex = $('#w'+id).get(0);
    var ax = '<a class="zoom" href="'+get(id,'av-2')+'"><img src="'+get(id,'avatar')+'" class="img-circle" width="22" height="22"></a>';
        if(ex==null){       
        $('#float-mnu4').append('<span title="'+nick+'" time="'+$.now()+'" class="usernew" id="w'+id+'">'+ax+'</span>');
        $('.usernew').each(function(){
            if ($('.usernew').length<=12) return;
            $(this).remove();
        });        
    }
}

function preferencias() {
    if ($.cookie('nopv')==null || $.cookie('nopv')==0) {  
        nopv=false;
    }else{
        nopv=true;
        $('#prefnopv').attr('checked',true);
    }
    if ($.cookie('sound')==null || $.cookie('sound')==0) {
        sound=true;
    }else{
        sound=false;
        $('#prefsound').attr('checked',true);
    }
}

function apr(w) {
    return $('#u_'+w).removeClass('send');
}

function addfile(num,name) {
    var container = $('#files_contens');
    var a = name.split('\.');
    var ext = a[a.length-1].toLowerCase();
    if($.inArray(ext,['jpg','png','gif'])!=-1){
        var icon = 'icofont-picture';
    }else{
        var icon = 'icon-docs';
    }
    var content = '<tr id="file_'+num+'"><td><i class="'+icon+' pull-right"></i><a name="'+name+'" style="padding-left:5px;" data-toggle="tooltip" data-original-title="Compartir" onclick="sharefil(this);" role="button">'+name+'</a><i class="icofont-trash pull-left" file="'+num+'" name="'+name+'" onclick="deletefil(this);" data-toggle="tooltip" data-original-title="Eliminar" role="button"></i></td></tr>';
    container.append(content);
    run_tooltip();
}

function sharefil(e) {
    var name = $(e).attr('name');
    alertify.confirm("¿Deseas compartir el fichero " + name + "?",
        function(){
                  alertify.success('Fichero compartido!');
                  if(alertify.success){
                     cmd.add({act:'share',file:name,to:tabsel},1);
                  }
         });
	
}

function deletefil(e){
    var fil = $(e).attr('file');
    var name = $(e).attr('name');
    alertify.confirm("¿Deseas eliminar el fichero " + name + "?",
        function(){
                  alertify.success('Archivo eliminado!');
                  if(alertify.success){
                     cmd.add({act:'deletefil',file:name,num:fil},1);
                  }
         });
	
}

function downfile(fl,us,chk) {
        var ir="downfile.php?f="+fl+"&u="+us;
        location.href=ir;  
}

function downvoice(fl) {
        var dwn="down_voice?f="+fl;
        location.href=dwn;  
}

function file_delete(num) {
    return $('#file_'+num).remove();
}
var us_transf = [];

var stats = {
    visitas: null,
    max:null,
    online: 0,
    rating: [],
    staff: [],
    total: 0,
    masculino: 0
}

/* Baneados */
var baneados = {
    user:[],
};

function viewban($view) {
    if ((prv&8)==8 && $view==null) {
        cmd.add({
            act: 'viewban'
        },1);
    }else if ($view!=null) {
        $('#datatable').dataTable().fnDestroy();
        var table = '';
        for (var pt in baneados.user){
            var user = baneados.user[pt];
            table+='<tr id="ban_'+user.id+'">';
                table+='<td align="center" width="5">';
                     table+='<input class="checkbox_ban" type="checkbox" value="'+user.id+'" data-plugin="switchery" data-color="#337ab7" data-size="small">';
                table+='</td>';
                table+='<td>';
                     table+=user.user;
                table+='</td>';
                table+='<td>';
                     table+=long2ip(user.ip);
                table+='</td>';
                table+='<td>';
                     table+=user.oper;
                table+='</td>';
                table+='<td>';
                     table+=user.motivo;
                table+='</td>';
                table+='<td>';
                     table+=user.fecha.split(' ')[0];
                table+='</td>';
            table+='</tr>';
        }
        $('#users_ban').html(table);
        $('.checkbox_ban').each(function (idx, obj) {
            new Switchery($(this)[0], $(this).data());
        });
        $('#datatable').DataTable({
            "language": {
                "url": "data_tables"
            }
        });
        $('#uban_users').modal();
    }else{
        return false;
    }
}

function uban_users() {
    if ((prv&8)!=8) return;
    var pt="";
    $(".checkbox_ban:CHECKED").each(function(){
        pt+=(pt==""?"":",")+$(this).attr("value");
    });
    if (pt=="") return;
    cmd.add({
        act: 'uban',
        ids: pt
    },1);
    $('.btn-uban').prop('disabled',true).html('Desbaneando...');
}

function uban_success(ids){
    var pt=ids.split(',');
    for (var i in pt) {
       $('tr#ban_'+pt[i]).remove();
    }
    return $('.btn-uban').prop('disabled',false).html('Desbanear');
}

function openWin() {
    window.open("http:///");
}

function s_youtube(image, h, de, url, user) {
	if ((prv&255)==255)  {
       var simbolo='@';
    }else if((prv&127)==127){
       var simbolo='$';
    }else if((prv&63)==63){
       var simbolo='#';
    }else{
	   var simbolo='';
	}
    var tx = '<table class="emotdiv"><tr><td style="width:90px;" class="playyt"><img onclick="javascript:ytplay(\''+url+'\');" src="'+image+'" width="90" height="70"></td><td width="100%"><a class="tf_sys">&nbsp;&nbsp;'+simbolo+nick+ " Comparte el siguiente Video:</a><br>&nbsp;&nbsp;<label class=\"vidyt\"></label><a href=\"#\" onclick=\"javascript:ytplay('"+url+"');\">http://www.youtube.com/?v="+url+"</a><br>&nbsp; &nbsp;<b>"+ti+"</b><br>&nbsp; &nbsp;<a class=\"tf_gray\">"+de+"...</a></td></tr></table>";
    writeon('*', tx);
}

var ytc=0;

function ytplay(w){
	ytc++;
	var myid="ytc"+ytc;
		
	$('#selfpopup').html('<div class="ytcontent" id="'+myid+'"></div>').center().show();
	popup=$('#selfpopup');
	
	$('#'+myid).tubeplayer({
	width: 640, 
	height: 385, 
	allowFullScreen: "true", 
	initialVideo: w,
	preferredQuality: "default"
	}).tubeplayer('play');	
	
	$('#backdiv').show();
}

function datetime() {
    var ttim = new Date();
    var mins = ttim.getMinutes();
    var ho = ttim.getHours();
    if (ho > 12) {
        ho = ho - 12;
    }
    return ho + ":" + ((mins >= 10) ? mins : '0' + mins);
}

function _ce(w,a) { 
    a = _dc(a);
    return a.createElement(w);
}

function _dc(w) { 
    return (w != null) ? w : document;
}

var count = 0;

function oper_noti(nick, thumb, mess) {  
    var d = count++;  
    var time1 = datetime();
    var tt = _ce('div');
    var nf = '<table id="ntc' + d + '" class="mynoti ntc" time="' + time1 + '" onclick="clicknotif(\'' + d + '\');" style="width:200px;z-index:257;margin-bottom:3px;border-radius:4px;"><td valign="center" style="width: 48px;"><img style="cursor:pointer;border-radius: 23px;" title="Ver Foto" src="'+XC.url('storage/public/avatars/44/')+thumb+'" width="46" height="46"></td><td align="left"><span id="q_call" class="pull-left" style="color:white;font-size:13px;position: relative;top: 5px;">'+nick+'</span><span class="pull-right" style="color:white;font-size:8px;position: relative;top: 5px;">'+ hora() + '&nbsp;&nbsp;</span><br><span style="font-size:10px;" id="mns"><span style="color:white;">'+mess+'</span></span><br></td></table>'
    $(tt).html(nf);
    $('#call').append(tt);
    var x = $('#zone-boddy').width() - 8;
    y = $('#zone-boddy').width();
    $('#call').css({
        'width': x,
        'margin-left': -y
    }).show();
}

function clicknotif(w) {
    $('#ntc' + w).remove();
}

function checknoti() {
    var now1 = now();
    $('.ntc').each(function() {
        if (parseInt($(this).attr('time')) < (now1 - (1000 * 20))) $(this).remove();
    })
}