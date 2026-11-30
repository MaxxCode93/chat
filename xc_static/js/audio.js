// Audio ------------------------------------

const init = () => {
        const tieneSoporteUserMedia = () =>
            !!(navigator.mediaDevices.getUserMedia)
        if (typeof MediaRecorder === "undefined" || !tieneSoporteUserMedia())
            return alertify.danger('Tu navegador web no cumple los requisitos; por favor, actualiza a un navegador decente como Firefox o Google Chrome');

        const $listaDeDispositivos = document.querySelector("#listaDeDispositivos"),
            $duracion = document.querySelector("#duracion"),
            $btnComenzarGrabacion = document.querySelector("#btnComenzarGrabacion"),
            $btnDetenerGrabacion = document.querySelector("#btnDetenerGrabacion");

        const limpiarSelect = () => {
            for (let x = $listaDeDispositivos.options.length - 1; x >= 0; x--) {
                $listaDeDispositivos.options.remove(x);
            }
        }

        const segundosATiempo = numeroDeSegundos => {
            let horas = Math.floor(numeroDeSegundos / 60 / 60);
            numeroDeSegundos -= horas * 60 * 60;
            let minutos = Math.floor(numeroDeSegundos / 60);
            numeroDeSegundos -= minutos * 60;
            numeroDeSegundos = parseInt(numeroDeSegundos);
            if (horas < 10) horas = "0" + horas;
            if (minutos < 10) minutos = "0" + minutos;
            if (numeroDeSegundos < 10) numeroDeSegundos = "0" + numeroDeSegundos;

            return `${horas}:${minutos}:${numeroDeSegundos}`;
        };

        let tiempoInicio, mediaRecorder, idIntervalo;
        const refrescar = () => {
                $duracion.textContent = segundosATiempo((Date.now() - tiempoInicio) / 1000);
            }

        const llenarLista = () => {
            navigator
                .mediaDevices
                .enumerateDevices()
                .then(dispositivos => {
                    limpiarSelect();
                    dispositivos.forEach((dispositivo, indice) => {
                        if (dispositivo.kind === "audioinput") {
                            const $opcion = document.createElement("option");
                            $opcion.text = dispositivo.label || `Dispositivo ${indice + 1}`;
                            $opcion.value = dispositivo.deviceId;
                            $listaDeDispositivos.appendChild($opcion);
                        }
                    })
                })
        };

        const comenzarAContar = () => {
            tiempoInicio = Date.now();
            idIntervalo = setInterval(refrescar, 500);
        };

        const comenzarAGrabar = () => {
            if (!$listaDeDispositivos.options.length) return alertify.success('No hay dispositivos');

            if (mediaRecorder) return alertify.success('Ya se estÃ¡ grabando!');

            navigator.mediaDevices.getUserMedia({
                    audio: {
                        deviceId: $listaDeDispositivos.value,
                    }
                })
                .then(stream => {

                    mediaRecorder = new MediaRecorder(stream);
                    mediaRecorder.start();
                    comenzarAContar();

                    const fragmentosDeAudio = [];

                    mediaRecorder.addEventListener("dataavailable", evento => {

                        fragmentosDeAudio.push(evento.data);
                    });

                    mediaRecorder.addEventListener("stop", () => {

                        stream.getTracks().forEach(track => track.stop());

                        detenerConteo();

                        const blobAudio = new Blob(fragmentosDeAudio);
                        const formData = new FormData();

                        formData.append("audio", blobAudio);
                        const RUTA_SERVIDOR = "save_voice";
                        $duracion.textContent = "Subiendo...";
                        fetch(RUTA_SERVIDOR, {
                                method: "POST",
                                body: formData,
                            })
                            .then(respuestaRaw => respuestaRaw.text()) 
                            .then(record_voice => {

                                console.log("La respuesta: ", record_voice);
								var container = $('#audio_contens');
                                var a = name.split('\.');
                                var content = '<tr id="file_'+record_voice+'"><td><i class="icofont-microphone-alt pull-right"></i><a name="'+record_voice+'" style="padding-left:5px;" data-toggle="tooltip" data-original-title="Compartir" onclick="sharevoice(this);" role="button">'+record_voice+'</a></td></tr>';
                                container.append(content);
                                $duracion.innerHTML = ``
                                cmd.add({act:'share_voice',file:record_voice,to:tabsel},1);
                            })
                    });
                })
                .catch(error => {

                    console.log(error)
                });
        };

        const detenerConteo = () => {
            clearInterval(idIntervalo);
            tiempoInicio = null;
            $duracion.textContent = "";
        }

        const detenerGrabacion = () => {
            if (!mediaRecorder) return alertify.warning('No se estÃ¡ grabando');
            mediaRecorder.stop();
            mediaRecorder = null;
        };

        $btnComenzarGrabacion.addEventListener("click", comenzarAGrabar);
		
		$(document.body).on('click','#btnComenzarGrabacion', function(ev){ 
		if(ev.which == 1) { 
		$('#btnComenzarGrabacion').prop('disabled',true).html('<i class="icon-microphone"></i>'); } 
		});
			
        $btnDetenerGrabacion.addEventListener("click", detenerGrabacion);
		
		$(document.body).on('click','#btnDetenerGrabacion', function(ev){ 
		if(ev.which == 1) { 
		$('#btnComenzarGrabacion').prop('disabled',false).html('<i class="icon-microphone"></i>'); } 
		});
		
        llenarLista();
    }

document.addEventListener("DOMContentLoaded", init);
	 
 function sharevoice(e) {
    var name = $(e).attr('name');
    alertify.confirm("¿Deseas compartir el fichero " + name + "?",
        function(){
                  alertify.success('Fichero compartido!');
                  if(alertify.success){
                     cmd.add({act:'share_voice',file:name,to:tabsel},1);
                  }
         });
		
}  

