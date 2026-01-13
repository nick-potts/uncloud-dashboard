package pb

import (
	_ "embed"
	"fmt"
	"sync"

	"google.golang.org/protobuf/proto"
	"google.golang.org/protobuf/reflect/protodesc"
	"google.golang.org/protobuf/reflect/protoreflect"
	"google.golang.org/protobuf/types/descriptorpb"
	"google.golang.org/protobuf/types/dynamicpb"
)

//go:embed descriptor.pb
var descriptorData []byte

var (
	loadOnce               sync.Once
	addMachineRequestDesc  protoreflect.MessageDescriptor
	addMachineResponseDesc protoreflect.MessageDescriptor
	loadErr                error
)

func loadDescriptors() {
	var fileset descriptorpb.FileDescriptorSet
	if err := proto.Unmarshal(descriptorData, &fileset); err != nil {
		loadErr = fmt.Errorf("unmarshal descriptor set: %w", err)
		return
	}

	files, err := protodesc.NewFiles(&fileset)
	if err != nil {
		loadErr = fmt.Errorf("load descriptor set: %w", err)
		return
	}

	reqDesc, err := files.FindDescriptorByName("api.AddMachineRequest")
	if err != nil {
		loadErr = fmt.Errorf("find AddMachineRequest: %w", err)
		return
	}
	respDesc, err := files.FindDescriptorByName("api.AddMachineResponse")
	if err != nil {
		loadErr = fmt.Errorf("find AddMachineResponse: %w", err)
		return
	}

	addMachineRequestDesc = reqDesc.(protoreflect.MessageDescriptor)
	addMachineResponseDesc = respDesc.(protoreflect.MessageDescriptor)
}

func NewAddMachineRequest() (*dynamicpb.Message, error) {
	loadOnce.Do(loadDescriptors)
	if loadErr != nil {
		return nil, loadErr
	}

	return dynamicpb.NewMessage(addMachineRequestDesc), nil
}

func NewAddMachineResponse() (*dynamicpb.Message, error) {
	loadOnce.Do(loadDescriptors)
	if loadErr != nil {
		return nil, loadErr
	}

	return dynamicpb.NewMessage(addMachineResponseDesc), nil
}
